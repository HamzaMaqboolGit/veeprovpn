<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class BulkImportService
{
    private const ISO_CODES = 'AD AE AF AG AI AL AM AO AQ AR AS AT AU AW AX AZ BA BB BD BE BF BG BH BI BJ BL BM BN BO BQ BR BS BT BV BW BY BZ CA CC CD CF CG CH CI CK CL CM CN CO CR CU CV CW CX CY CZ DE DJ DK DM DO DZ EC EE EG EH ER ES ET FI FJ FK FM FO FR GA GB GD GE GF GG GH GI GL GM GN GP GQ GR GS GT GU GW GY HK HM HN HR HT HU ID IE IL IM IN IO IQ IR IS IT JE JM JO JP KE KG KH KI KM KN KP KR KW KY KZ LA LB LC LI LK LR LS LT LU LV LY MA MC MD ME MF MG MH MK ML MM MN MO MP MQ MR MS MT MU MV MW MX MY MZ NA NC NE NF NG NI NL NO NP NR NU NZ OM PA PE PF PG PH PK PL PM PN PR PS PT PW PY QA RE RO RS RU RW SA SB SC SD SE SG SH SI SJ SK SL SM SN SO SR SS ST SV SX SY SZ TC TD TF TG TH TJ TK TL TM TN TO TR TT TV TW TZ UA UG UM US UY UZ VA VC VE VG VI VN VU WF WS YE YT ZA ZM ZW';
    private const MAX_BYTES = 10485760;
    private const MAX_ROWS = 5000;
    private const MODULES = [
        'countries' => ['table' => 'Country', 'fields' => ['code','name','flag','enabled'], 'required' => ['code','name'], 'unique' => ['code']],
        'regions' => ['table' => 'Region', 'fields' => ['name','country_code'], 'required' => ['name','country_code'], 'unique' => ['name','country_code']],
        'locations' => ['table' => 'Location', 'fields' => ['name','city','code','country_code','region_name','enabled','displayOrder'], 'required' => ['name','city','code','country_code','region_name'], 'unique' => ['code']],
        'proxy-servers' => ['table' => 'ProxyServer', 'fields' => ['identifier','name','hostname','ipAddress','port','protocol','username','password','capacity','enabled','maintenance','location_code'], 'required' => ['identifier','name','hostname','port','protocol','location_code'], 'unique' => ['identifier']],
        'packages' => ['table' => 'Package', 'fields' => ['name','slug','description','monthlyPrice','yearlyPrice','currency','bandwidthBytes','unlimitedBandwidth','deviceLimit','active','popular','displayOrder'], 'required' => ['name','slug','monthlyPrice','yearlyPrice'], 'unique' => ['slug']],
        'feature-manager' => ['table' => 'Feature', 'fields' => ['key','name','enabled'], 'required' => ['key','name'], 'unique' => ['key']],
        'coupon-codes' => ['table' => 'Coupon', 'fields' => ['name','code','discountType','discountValue','currency','package_slugs','billingCycles','startsAt','expiresAt','maxRedemptions','maxPerCustomer','firstTimeOnly','duration','active'], 'required' => ['name','code','discountValue','startsAt'], 'unique' => ['code']],
        'users' => ['table' => 'User', 'fields' => ['email','name','phone'], 'required' => ['email'], 'unique' => ['email']],
    ];

    public function supports(string $module): bool { return isset(self::MODULES[$module]); }
    public function definition(string $module): array { abort_unless($this->supports($module), 404); return self::MODULES[$module]; }

    public function preview(string $module, UploadedFile|string|null $file = null, ?string $previewId = null, array $mapping = []): array
    {
        $definition = $this->definition($module);
        if ($previewId) {
            $payload = $this->readPreview($previewId);
            $payload['mapping'] = $this->normaliseMapping($mapping ?: ($payload['mapping'] ?? []), $payload['headers'], $definition['fields']);
        } else {
            abort_unless($file instanceof UploadedFile, 422, 'A CSV or XLSX file is required.');
            abort_if($file->getSize() > self::MAX_BYTES, 422, 'Files must be 10 MB or smaller.');
            $extension = strtolower($file->getClientOriginalExtension());
            abort_unless(in_array($extension, ['csv','xlsx'], true), 422, 'Only CSV and XLSX files are supported.');
            $rows = $this->readRows($file->getRealPath());
            abort_if(count($rows) > self::MAX_ROWS, 422, 'A maximum of 5,000 records can be imported at once.');
            $headers = array_keys($rows[0] ?? []);
            abort_if($headers === [], 422, 'The spreadsheet must contain a header row.');
            $payload = ['module' => $module, 'fileName' => $file->getClientOriginalName(), 'headers' => $headers, 'rows' => $rows, 'mapping' => $this->autoMapping($headers, $definition['fields'])];
            $previewId = (string) Str::uuid();
            Storage::disk('local')->put('imports/'.$previewId.'.bin', Crypt::encryptString(json_encode($payload, JSON_THROW_ON_ERROR)));
        }
        $payload['mapping'] = $this->normaliseMapping($payload['mapping'] ?? [], $payload['headers'], $definition['fields']);
        $mapped = $this->mapRows($payload['rows'], $payload['mapping'], $definition['fields']);
        $checked = $this->validateRows($module, $mapped, $definition);
        return ['previewId' => $previewId, 'fileName' => $payload['fileName'] ?? 'uploaded file', 'headers' => $payload['headers'], 'mapping' => $payload['mapping'], 'rows' => $this->safeRows($module, $mapped), 'counts' => $checked['counts'], 'errors' => $checked['errors'], 'duplicateRows' => $checked['duplicateRows'], 'fields' => $definition['fields']];
    }

    public function commit(string $module, string $previewId, string $duplicateMode, array $mapping = [], ?string $userId = null): array
    {
        abort_unless(in_array($duplicateMode, ['skip','update','reject'], true), 422, 'Invalid duplicate handling mode.');
        $definition = $this->definition($module); $payload = $this->readPreview($previewId);
        $payload['mapping'] = $this->normaliseMapping($mapping ?: ($payload['mapping'] ?? []), $payload['headers'], $definition['fields']);
        $mapped = $this->mapRows($payload['rows'], $payload['mapping'], $definition['fields']);
        $checked = $this->validateRows($module, $mapped, $definition);
        if ($checked['counts']['invalid'] > 0) return ['ok' => false, 'message' => 'Fix validation errors before importing.', 'counts' => $checked['counts'], 'errors' => $checked['errors']];
        if ($duplicateMode === 'reject' && $checked['counts']['duplicate'] > 0) return ['ok' => false, 'message' => 'Duplicates were found and the selected policy rejects them.', 'counts' => $checked['counts'], 'errors' => $checked['errors']];
        $historyId = (string) Str::uuid();
        DB::table('ImportHistory')->insert(['id'=>$historyId,'module'=>$module,'fileName'=>$payload['fileName'] ?? 'uploaded file','importedBy'=>$userId,'totalRecords'=>count($mapped),'status'=>'processing','createdAt'=>now()]);
        $result = ['ok'=>true,'historyId'=>$historyId,'total'=>count($mapped),'successful'=>0,'updated'=>0,'skipped'=>0,'failed'=>0,'errors'=>[]];
        try {
            DB::transaction(function () use (&$result, $module, $definition, $mapped, $duplicateMode): void {
                foreach ($mapped as $index => $row) {
                    try {
                        $existing = $this->findExisting($module, $row);
                        if ($existing && $duplicateMode === 'skip') { $result['skipped']++; continue; }
                        $data = $this->toDatabaseRow($module, $row);
                        if ($existing && $duplicateMode === 'update') { DB::table($definition['table'])->where('id', $existing->id)->update($data); $result['updated']++; }
                        else { $data['id'] = (string) Str::uuid(); DB::table($definition['table'])->insert($data); $result['successful']++; if ($module === 'users') $this->createInvitationToken($data['id']); }
                    } catch (\Throwable $e) { $result['failed']++; $result['errors'][] = ['row'=>$index+2,'message'=>$this->safeMessage($e)]; }
                }
                if ($result['failed'] > 0 && $result['successful'] === 0 && $result['updated'] === 0) throw new \RuntimeException('No records could be imported.');
            });
            $status = $result['failed'] > 0 ? 'completed_with_errors' : 'completed';
        } catch (\Throwable $e) { $result['ok']=false; $result['message']=$this->safeMessage($e); $status='failed'; }
        DB::table('ImportHistory')->where('id',$historyId)->update(['successfulRecords'=>$result['successful'],'updatedRecords'=>$result['updated'],'skippedRecords'=>$result['skipped'],'failedRecords'=>$result['failed'],'status'=>$status,'errors'=>json_encode($result['errors'], JSON_UNESCAPED_SLASHES),'completedAt'=>now()]);
        Storage::disk('local')->delete('imports/'.$previewId.'.bin');
        if ($userId && DB::getSchemaBuilder()->hasTable('AuditLog')) DB::table('AuditLog')->insert(['id'=>(string) Str::uuid(),'userId'=>$userId,'action'=>'BULK_IMPORT','entity'=>$definition['table'],'entityId'=>$historyId,'metadata'=>json_encode(['module'=>$module,'total'=>$result['total'],'successful'=>$result['successful'],'updated'=>$result['updated'],'skipped'=>$result['skipped'],'failed'=>$result['failed']]),'createdAt'=>now()]);
        return $result + ['status'=>$status];
    }

    public function template(string $module, string $format)
    {
        $definition = $this->definition($module); $headers = $definition['fields'];
        if ($format === 'csv') return response()->streamDownload(function () use ($headers): void { $out=fopen('php://output','w'); fputcsv($out,$headers); fclose($out); }, $module.'-import-template.csv', ['Content-Type'=>'text/csv']);
        abort_unless($format === 'xlsx', 404); $spreadsheet=new Spreadsheet(); $sheet=$spreadsheet->getActiveSheet(); foreach ($headers as $i=>$header) $sheet->setCellValueByColumnAndRow($i+1,1,$header); $writer=new Xlsx($spreadsheet); return response()->streamDownload(function () use ($writer): void { $writer->save('php://output'); }, $module.'-import-template.xlsx', ['Content-Type'=>'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    public function histories() { return DB::table('ImportHistory')->orderByDesc('createdAt')->limit(100)->get(); }
    public function errors(string $id) { $history=DB::table('ImportHistory')->where('id',$id)->firstOrFail(); $errors=json_decode((string)$history->errors,true) ?: []; return response()->streamDownload(function () use ($errors): void { $out=fopen('php://output','w'); fputcsv($out,['row','message']); foreach($errors as $error) fputcsv($out,[$error['row']??'', $error['message']??'']); fclose($out); }, 'import-errors-'.$id.'.csv', ['Content-Type'=>'text/csv']); }

    private function readRows(string $path): array { $reader=IOFactory::createReaderForFile($path); $reader->setReadDataOnly(true); $sheet=$reader->load($path)->getActiveSheet(); $raw=$sheet->toArray(null,true,true,true); $headers=array_map(fn($v)=>$this->header((string)$v), array_shift($raw) ?: []); $headers=array_values(array_filter($headers)); $rows=[]; foreach($raw as $line){$row=[]; $empty=true; foreach($headers as $i=>$header){$value=$line[array_keys($line)[$i]??'']??null; $value=is_string($value)?trim($value):$value; if($value!==null && $value!=='')$empty=false; $row[$header]=$value;} if(!$empty)$rows[]=$row;} return $rows; }
    private function header(string $header): string { return strtolower(trim(preg_replace('/[^a-zA-Z0-9]+/','_', $header), '_')); }
    private function autoMapping(array $headers,array $fields): array { $map=[]; foreach($fields as $field){$map[$field]=in_array($field,$headers,true)?$field:(in_array($this->header($field),$headers,true)?$this->header($field):null);} return $map; }
    private function normaliseMapping(array $mapping,array $headers,array $fields): array { $out=[]; foreach($fields as $field)$out[$field]=isset($mapping[$field])&&in_array($mapping[$field],$headers,true)?$mapping[$field]:null; return $out; }
    private function mapRows(array $rows,array $mapping,array $fields): array { return array_map(function($row)use($mapping,$fields){$out=[];foreach($fields as $field)$out[$field]=$mapping[$field]!==null?($row[$mapping[$field]]??null):null;return $out;},$rows); }
    private function validateRows(string $module,array $rows,array $definition): array { $errors=[];$duplicateRows=[];$seen=[];$invalid=0;$duplicate=0; foreach($rows as $i=>$row){$rowErrors=[];$hardError=false;foreach($definition['required'] as $field)if($row[$field]===null||$row[$field]===''){ $rowErrors[]=$field.' is required';$hardError=true; } foreach($row as $field=>$value)if(is_string($value)&&preg_match('/^[=+@]/',$value)){ $rowErrors[]=$field.' contains a formula';$hardError=true; } if($module==='countries'&&$row['code']&&!in_array(strtoupper((string)$row['code']),explode(' ',self::ISO_CODES),true)){$rowErrors[]='code must be a valid ISO country code';$hardError=true;} if($module==='users'&&$row['email']&&!filter_var($row['email'],FILTER_VALIDATE_EMAIL)){$rowErrors[]='email is invalid';$hardError=true;} $key=$this->key($module,$row);if($key!==''&&isset($seen[$key])){$duplicate++;$duplicateRows[]=$i+2;$rowErrors[]='duplicate record in file';}$seen[$key]=true; if($this->findExisting($module,$row)){$duplicate++;$duplicateRows[]=$i+2;$rowErrors[]='record already exists';} if($rowErrors)$errors[]=['row'=>$i+2,'message'=>implode('; ',$rowErrors)];if($hardError)$invalid++;} return ['counts'=>['total'=>count($rows),'valid'=>count($rows)-$invalid,'invalid'=>$invalid,'duplicate'=>$duplicate],'errors'=>$errors,'duplicateRows'=>array_values(array_unique($duplicateRows))]; }
    private function key(string $module,array $row): string { return match($module){ 'regions'=>strtolower((string)$row['name'].'|'.(string)$row['country_code']), default=>strtolower((string)($row[self::MODULES[$module]['unique'][0]]??''))}; }
    private function findExisting(string $module,array $row): ?object { $d=$this->definition($module);$q=DB::table($d['table']); if($module==='regions'){ $country=DB::table('Country')->where('code',strtoupper((string)$row['country_code']))->first(); return $country?$q->where('name',$row['name'])->where('countryId',$country->id)->first():null;} return $q->where(self::MODULES[$module]['unique'][0],$row[self::MODULES[$module]['unique'][0]]??null)->first(); }
    private function toDatabaseRow(string $module,array $row): array { $now=now(); $out=[]; foreach($row as $k=>$v)if($v!==null&&$v!=='')$out[$k]=$v; if($module==='countries'){$out['code']=strtoupper($out['code']);$out['flag']=$out['flag']??$this->flagFor($out['code']);} if($module==='regions'||$module==='locations'){ $country=DB::table('Country')->where('code',strtoupper((string)$row['country_code']))->firstOrFail();$out['countryId']=$country->id;unset($out['country_code']); if($module==='locations'){$region=DB::table('Region')->where('name',$row['region_name'])->where('countryId',$country->id)->firstOrFail();$out['regionId']=$region->id;unset($out['region_name']);}} if($module==='proxy-servers'){ $location=DB::table('Location')->where('code',$row['location_code'])->firstOrFail();$out['locationId']=$location->id;unset($out['location_code']); if(isset($out['password'])){$out['passwordEncrypted']=$this->encrypt((string)$out['password']);unset($out['password']);}} if($module==='packages'){$out['currency']=$out['currency']??'USD';} if($module==='users'){$out['email']=strtolower($out['email']);$out['passwordHash']=null;} if($module==='coupon-codes'){if(isset($out['package_slugs'])){$slugs=array_filter(array_map('trim',preg_split('/[,|]+/',(string)$out['package_slugs'])?:[]));$out['packageIds']=json_encode(DB::table('Package')->whereIn('slug',$slugs)->pluck('id')->values()->all());unset($out['package_slugs']);}} if(in_array($module,['users','coupon-codes'],true)){$out['createdAt']=$now;$out['updatedAt']=$now;} return $out; }
    private function flagFor(string $code): string { $letters=str_split(strtoupper($code)); return count($letters)===2 ? mb_chr(127397+ord($letters[0])).mb_chr(127397+ord($letters[1])) : '🏳️'; }
    private function createInvitationToken(string $userId): void { $token=Str::random(64); DB::table('PasswordResetToken')->insert(['id'=>(string)Str::uuid(),'userId'=>$userId,'tokenHash'=>hash('sha256',$token),'expiresAt'=>now()->addDays(7)]); }
    private function encrypt(string $value): string { $secret=(string)config('services.veepro.proxy_credentials_key'); abort_unless($secret!=='',422,'PROXY_CREDENTIALS_KEY is required to import credentials');$iv=random_bytes(12);$tag='';$cipher=openssl_encrypt($value,'aes-256-gcm',hash('sha256',$secret,true),OPENSSL_RAW_DATA,$iv,$tag);abort_unless($cipher!==false,500,'Credential encryption failed');return base64_encode($iv).'.'.base64_encode($tag).'.'.base64_encode($cipher); }
    private function readPreview(string $id): array { abort_unless(preg_match('/^[0-9a-f-]{36}$/i',$id),422,'Invalid preview.'); $path='imports/'.$id.'.bin'; abort_unless(Storage::disk('local')->exists($path),422,'The preview has expired.'); return json_decode(Crypt::decryptString(Storage::disk('local')->get($path)),true,512,JSON_THROW_ON_ERROR); }
    private function safeRows(string $module,array $rows): array { return array_map(function($row)use($module){if($module==='proxy-servers'&&array_key_exists('password',$row))$row['password']='••••••••';return $row;},array_slice($rows,0,100)); }
    private function safeMessage(\Throwable $e): string { return str_contains(strtolower($e->getMessage()),'duplicate')?'A unique value already exists.':'The row could not be imported.'; }
}
