<?php

namespace App\Services;

use App\Services\Imports\ImportColumnMapper;
use App\Services\Imports\ImportDefinitionRegistry;
use App\Services\Imports\ImportFileParser;
use App\Services\Imports\ImportRelationshipResolver;
use App\Services\Imports\ImportValidator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

final class BulkImportService
{
    public function __construct(
        private readonly ImportDefinitionRegistry $registry,
        private readonly ImportFileParser $parser,
        private readonly ImportColumnMapper $mapper,
        private readonly ImportRelationshipResolver $relationships,
        private readonly ImportValidator $validator,
    ) {}

    public function supports(string $module): bool { return $this->registry->supports($module); }
    public function definition(string $module): array { return $this->registry->get($module); }

    public function preview(string $module, UploadedFile|string|null $file = null, ?string $previewId = null, array $mapping = []): array
    {
        $definition = $this->definition($module);
        if ($previewId) $payload = $this->readPreview($previewId);
        else {
            abort_unless($file instanceof UploadedFile, 422, 'A CSV, XLSX or XLS file is required.');
            $parsed = $this->parser->parse($file);
            $previewId = (string) Str::uuid();
            $payload = ['module' => $module, 'fileName' => $file->getClientOriginalName(), 'headers' => $parsed['headers'], 'rows' => $parsed['rows'], 'mapping' => $this->mapper->auto($parsed['headers'], $definition['fields'])];
            Storage::disk('local')->put('imports/'.$previewId.'.bin', Crypt::encryptString(json_encode($payload, JSON_THROW_ON_ERROR)));
        }
        $payload['mapping'] = $this->mapper->normalise($mapping ?: ($payload['mapping'] ?? []), $payload['headers'], $definition['fields']);
        $mapped = $this->mapper->rows($payload['rows'], $payload['mapping'], $definition['fields']);
        $checked = $this->check($module, $mapped, $definition);
        return ['previewId' => $previewId, 'fileName' => $payload['fileName'] ?? 'uploaded file', 'headers' => $payload['headers'], 'mapping' => $payload['mapping'], 'rows' => $this->safeRows($module, $mapped), 'counts' => $checked['counts'], 'errors' => $checked['errors'], 'duplicateRows' => $checked['duplicateRows'], 'fields' => $definition['fields']];
    }

    public function commit(string $module, string $previewId, string $duplicateMode, array $mapping = [], ?string $userId = null, bool $createReferences = false): array
    {
        abort_unless(in_array($duplicateMode, ['skip', 'update', 'reject'], true), 422, 'Invalid duplicate handling mode.');
        $definition = $this->definition($module); $payload = $this->readPreview($previewId);
        $payload['mapping'] = $this->mapper->normalise($mapping ?: ($payload['mapping'] ?? []), $payload['headers'], $definition['fields']);
        $mapped = $this->mapper->rows($payload['rows'], $payload['mapping'], $definition['fields']);
        $checked = $this->check($module, $mapped, $definition, $createReferences);
        if ($checked['counts']['invalid'] > 0) return ['ok' => false, 'message' => 'Fix the validation errors before importing.', 'counts' => $checked['counts'], 'errors' => $checked['errors']];
        if ($duplicateMode === 'reject' && $checked['counts']['duplicate'] > 0) return ['ok' => false, 'message' => 'Duplicates were found and the selected policy rejects them.', 'counts' => $checked['counts'], 'errors' => $checked['errors']];
        $historyId = (string) Str::uuid();
        DB::table('ImportHistory')->insert(['id' => $historyId, 'module' => $module, 'fileName' => $payload['fileName'] ?? 'uploaded file', 'importedBy' => $userId, 'totalRecords' => count($mapped), 'status' => 'processing', 'createdAt' => now()]);
        $result = ['ok' => true, 'historyId' => $historyId, 'total' => count($mapped), 'successful' => 0, 'updated' => 0, 'skipped' => 0, 'failed' => 0, 'errors' => []]; $cache = [];
        try {
            DB::transaction(function () use (&$result, $module, $definition, $mapped, $duplicateMode, $createReferences, &$cache): void {
                foreach ($mapped as $index => $row) {
                    try {
                        $existing = $this->findExisting($module, $row);
                        if ($existing && $duplicateMode === 'skip') { $result['skipped']++; continue; }
                        if ($existing && $duplicateMode === 'reject') { $result['failed']++; $result['errors'][] = $this->rowError($index, $row, $definition, 'Duplicate record exists.'); continue; }
                        [$data, $relationshipError] = $this->relationships->resolve($module, $row, $cache, $createReferences);
                        if ($relationshipError) throw new \InvalidArgumentException($relationshipError['message']);
                        $data = $this->toDatabaseRow($module, $data);
                        if ($existing && $duplicateMode === 'update') { DB::table($definition['table'])->where('id', $existing->id)->update($data); $result['updated']++; }
                        else { $data['id'] = (string) Str::uuid(); DB::table($definition['table'])->insert($data); $result['successful']++; }
                    } catch (\Throwable $e) {
                        Log::warning('Bulk import row failed', ['module' => $module, 'row' => $index + 2, 'exception' => get_class($e), 'message' => $e->getMessage()]);
                        $result['failed']++;
                        $result['errors'][] = $this->rowError($index, $row, $definition, $this->safeMessage($e));
                    }
                }
                if ($result['failed'] > 0 && $result['successful'] === 0 && $result['updated'] === 0 && $result['skipped'] === 0) throw new \RuntimeException('No records could be imported.');
            });
            $status = $result['failed'] > 0 ? 'completed_with_errors' : 'completed';
        } catch (\Throwable $e) { $result['ok'] = false; $result['message'] = $this->safeMessage($e); $status = 'failed'; }
        DB::table('ImportHistory')->where('id', $historyId)->update(['successfulRecords' => $result['successful'], 'updatedRecords' => $result['updated'], 'skippedRecords' => $result['skipped'], 'failedRecords' => $result['failed'], 'status' => $status, 'errors' => json_encode($result['errors'], JSON_UNESCAPED_SLASHES), 'completedAt' => now()]);
        Storage::disk('local')->delete('imports/'.$previewId.'.bin');
        if ($userId && DB::getSchemaBuilder()->hasTable('AuditLog')) DB::table('AuditLog')->insert(['id' => (string) Str::uuid(), 'userId' => $userId, 'action' => 'BULK_IMPORT', 'entity' => $definition['table'], 'entityId' => $historyId, 'metadata' => json_encode(['module' => $module, 'total' => $result['total'], 'successful' => $result['successful'], 'updated' => $result['updated'], 'skipped' => $result['skipped'], 'failed' => $result['failed'], 'createReferences' => $createReferences]), 'createdAt' => now()]);
        return $result + ['status' => $status];
    }

    public function template(string $module, string $format)
    {
        $headers = $this->definition($module)['fields'];
        if ($format === 'csv') return response()->streamDownload(function () use ($headers): void { $out = fopen('php://output', 'w'); fputcsv($out, $headers); fclose($out); }, $module.'-import-template.csv', ['Content-Type' => 'text/csv']);
        abort_unless($format === 'xlsx', 404); $spreadsheet = new Spreadsheet();
        foreach ($headers as $index => $header) $spreadsheet->getActiveSheet()->setCellValueByColumnAndRow($index + 1, 1, $header);
        $writer = new Xlsx($spreadsheet); return response()->streamDownload(static function () use ($writer): void { $writer->save('php://output'); }, $module.'-import-template.xlsx', ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    public function histories() { return DB::table('ImportHistory')->orderByDesc('createdAt')->limit(100)->get(); }
    public function errors(string $id) { $history = DB::table('ImportHistory')->where('id', $id)->firstOrFail(); $errors = json_decode((string) $history->errors, true) ?: []; return response()->streamDownload(function () use ($errors): void { $out = fopen('php://output', 'w'); fputcsv($out, ['row', 'identifier', 'field', 'value', 'message']); foreach ($errors as $error) foreach (($error['errors'] ?? [['message' => $error['message'] ?? '']]) as $detail) fputcsv($out, [$error['row'] ?? '', $error['identifier'] ?? '', $detail['field'] ?? '', $detail['value'] ?? '', $detail['message'] ?? '']); fclose($out); }, 'import-errors-'.$id.'.csv', ['Content-Type' => 'text/csv']); }

    private function check(string $module, array $rows, array $definition, bool $allowMissingReferences = false): array { return $this->validator->validate($module, $rows, $definition, function (string $name, array $row, array &$cache): array { return $this->relationships->resolve($name, $row, $cache); }, fn (string $name, array $row): ?object => $this->findExisting($name, $row), $allowMissingReferences); }
    private function findExisting(string $module, array $row): ?object { $definition = $this->definition($module); if ($module === 'regions') { $country = DB::table('Country')->where('code', strtoupper((string) ($row['country_code'] ?? '')))->first(); return $country ? DB::table('Region')->where('countryId', $country->id)->whereRaw('LOWER(name) = ?', [strtolower((string) ($row['name'] ?? ''))])->first() : null; } $field = $definition['unique'][0]; return DB::table($definition['table'])->where($field, $row[$field] ?? null)->first(); }
    private function toDatabaseRow(string $module, array $row): array { $out = []; $bools = ['enabled', 'active', 'maintenance', 'popular', 'unlimitedBandwidth', 'firstTimeOnly']; $ints = ['port', 'capacity', 'deviceLimit', 'displayOrder', 'maxRedemptions', 'maxPerCustomer', 'bandwidthBytes']; foreach ($row as $key => $value) { if ($value === null || $value === '') continue; if (in_array($key, $bools, true)) $value = filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ?? in_array(strtolower((string) $value), ['1', 'yes', 'true'], true); if (in_array($key, $ints, true)) $value = (int) $value; $out[$key] = $value; } if ($module === 'countries') { $out['code'] = strtoupper((string) $out['code']); $out['flag'] = $out['flag'] ?? $this->flagFor($out['code']); } if ($module === 'proxy-servers' && array_key_exists('password', $out)) { $out['passwordEncrypted'] = $this->encrypt((string) $out['password']); unset($out['password']); } if (in_array($module, ['users', 'coupon-codes'], true)) { $out['createdAt'] = now(); $out['updatedAt'] = now(); } return $out; }
    private function rowError(int $index, array $row, array $definition, string $message): array { return ['row' => $index + 2, 'identifier' => (string) ($row[$definition['unique'][0]] ?? ''), 'errors' => [['field' => $definition['unique'][0], 'value' => '[redacted]', 'message' => $message]], 'message' => $message]; }
    private function flagFor(string $code): string { $letters = str_split(strtoupper($code)); return count($letters) === 2 ? mb_chr(127397 + ord($letters[0])).mb_chr(127397 + ord($letters[1])) : '🏳️'; }
    private function encrypt(string $value): string { $secret = (string) config('services.veepro.proxy_credentials_key'); abort_unless($secret !== '', 422, 'Proxy credential encryption is not configured.'); $iv = random_bytes(12); $tag = ''; $cipher = openssl_encrypt($value, 'aes-256-gcm', hash('sha256', $secret, true), OPENSSL_RAW_DATA, $iv, $tag); abort_unless($cipher !== false, 500, 'Credential encryption failed.'); return base64_encode($iv).'.'.base64_encode($tag).'.'.base64_encode($cipher); }
    private function readPreview(string $id): array { abort_unless(preg_match('/^[0-9a-f-]{36}$/i', $id), 422, 'Invalid preview.'); $path = 'imports/'.$id.'.bin'; abort_unless(Storage::disk('local')->exists($path), 422, 'The preview has expired.'); return json_decode(Crypt::decryptString(Storage::disk('local')->get($path)), true, 512, JSON_THROW_ON_ERROR); }
    private function safeRows(string $module, array $rows): array { return array_map(function (array $row) use ($module): array { if ($module === 'proxy-servers' && array_key_exists('password', $row)) $row['password'] = '••••••••'; return $row; }, array_slice($rows, 0, 100)); }
    private function safeMessage(\Throwable $e): string { $message = strtolower($e->getMessage()); if (str_contains($message, 'duplicate') || str_contains($message, 'unique')) return 'A unique value already exists.'; if (str_contains($message, 'foreign') || str_contains($message, 'constraint')) return 'A referenced record could not be found.'; return 'The row could not be imported.'; }
}
