<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class VeeproSeedGeography extends Command
{
    protected $signature = 'veepro:seed-geography';
    protected $description = 'Idempotently populate the 249-country VEEPRO reference geography.';

    public function handle(): int
    {
        $groups = ['Africa' => 'DZ AO BJ BW BF BI CV CM CF TD KM CG CD DJ EG GQ ER SZ ET GA GM GH GN GW CI KE LS LR LY MG MW ML MR MU YT MA MZ NA NE NG RE RW SH ST SN SC SL SO ZA SS SD TZ TG TN UG EH ZM ZW IO TF', 'Europe' => 'AL AD AT BY BE BA BG HR CZ DK EE FO FI FR DE GI GR GG VA HU IS IE IM IT JE LV LI LT LU MT MD MC ME NL MK NO PL PT RO SM RS SK SI ES SJ SE CH UA GB AX', 'Asia' => 'AF AM AZ BH BD BT BN KH CN CY GE HK IN ID IR IQ IL JP JO KZ KP KR KW KG LA LB MO MY MV MN MM NP OM PK PS PH QA SA SG LK SY TW TJ TH TL TR TM AE UZ VN YE', 'North America' => 'AI AG AW BS BB BZ BM BQ VG CA KY CR CU CW DM DO SV GL GD GP GT HT HN JM MQ MX MS NI PA PR BL KN LC MF PM VC SX TT TC US VI', 'South America' => 'AR BO BR CL CO EC FK GF GY PY PE GS SR UY VE', 'Oceania' => 'AS AU CX CC CK FJ PF GU HM KI MH FM NR NC NZ NU NF MP PW PG PN WS SB TK TO TV UM VU WF', 'Antarctica' => 'AQ'];
        $codes = [];
        foreach ($groups as $group) $codes = array_merge($codes, preg_split('/\s+/', trim($group)));
        if (count($codes) !== 249 || count(array_unique($codes)) !== 249) { $this->error('Geography reference list is invalid.'); return self::FAILURE; }
        $names = class_exists(\IntlDisplayNames::class) ? new \IntlDisplayNames(['en'], \IntlDisplayNames::TYPE_REGION) : null;
        DB::transaction(function () use ($groups, $names): void {
            foreach ($groups as $region => $group) foreach (preg_split('/\s+/', trim($group)) as $code) {
                $country = DB::table('Country')->where('code', $code)->first(); $countryId = $country?->id ?: (string) Str::uuid();
                $flag = implode('', array_map(fn (string $letter): string => mb_chr(ord($letter) + 127397), str_split($code)));
                $attributes = ['name' => $names?->of($code) ?: $code, 'flag' => $flag, 'enabled' => $country->enabled ?? true];
                if ($country) {
                    // Never update an existing primary key during reference
                    // initialization; other tables may already reference it.
                    DB::table('Country')->where('code', $code)->update($attributes);
                } else {
                    DB::table('Country')->insert(['id' => $countryId, 'code' => $code, ...$attributes]);
                }
                $countryId = DB::table('Country')->where('code', $code)->value('id');
                if (!DB::table('Region')->where(['countryId' => $countryId, 'name' => $region])->exists()) DB::table('Region')->insert(['id' => (string) Str::uuid(), 'countryId' => $countryId, 'name' => $region]);
            }
        }, 3);
        $this->info('Verified reference geography for 249 ISO codes.'); return self::SUCCESS;
    }
}
