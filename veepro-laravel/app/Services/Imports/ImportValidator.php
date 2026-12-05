<?php

namespace App\Services\Imports;

final class ImportValidator
{
    private const ISO_CODES = 'AD AE AF AG AI AL AM AO AQ AR AS AT AU AW AX AZ BA BB BD BE BF BG BH BI BJ BL BM BN BO BQ BR BS BT BV BW BY BZ CA CC CD CF CG CH CI CK CL CM CN CO CR CU CV CW CX CY CZ DE DJ DK DM DO DZ EC EE EG EH ER ES ET FI FJ FK FM FO FR GA GB GD GE GF GG GH GI GL GM GN GP GQ GR GS GT GU GW GY HK HM HN HR HT HU ID IE IL IM IN IO IQ IR IS IT JE JM JO JP KE KG KH KI KM KN KP KR KW KY KZ LA LB LC LI LK LR LS LT LU LV LY MA MC MD ME MF MG MH MK ML MM MN MO MP MQ MR MS MT MU MV MW MX MY MZ NA NC NE NF NG NI NL NO NP NR NU NZ OM PA PE PF PG PH PK PL PM PN PR PS PT PW PY QA RE RO RS RU RW SA SB SC SD SE SG SH SI SJ SK SL SM SN SO SR SS ST SV SX SY SZ TC TD TF TG TH TJ TK TL TM TN TO TR TT TV TW TZ UA UG UM US UY UZ VA VC VE VG VI VN VU WF WS YE YT ZA ZM ZW';

    public function validate(string $module, array $rows, array $definition, callable $resolve, callable $existing, bool $allowMissingReferences = false): array
    {
        $errors = [];
        $duplicateRows = [];
        $seen = [];
        $invalid = 0;
        $duplicate = 0;
        $cache = [];
        foreach ($rows as $index => $row) {
            $rowErrors = [];
            foreach ($definition['required'] as $field) if (($row[$field] ?? null) === null || $row[$field] === '') $rowErrors[] = ['field' => $field, 'value' => null, 'message' => "$field is required."];
            foreach ($row as $field => $value) if (is_string($value) && preg_match('/^[=+@-]/', $value)) $rowErrors[] = ['field' => $field, 'value' => '[redacted]', 'message' => 'Formula-like values are not allowed.'];
            if ($module === 'countries' && !empty($row['code']) && !in_array(strtoupper((string) $row['code']), explode(' ', self::ISO_CODES), true)) $rowErrors[] = ['field' => 'code', 'value' => $row['code'], 'message' => 'Country code must be a valid ISO code.'];
            if ($module === 'users' && !empty($row['email']) && !filter_var($row['email'], FILTER_VALIDATE_EMAIL)) $rowErrors[] = ['field' => 'email', 'value' => $row['email'], 'message' => 'Email address is invalid.'];
            [$resolved, $relationshipError] = $resolve($module, $row, $cache);
            if ($relationshipError && !$allowMissingReferences) $rowErrors[] = $relationshipError;
            $key = $this->key($module, $row, $definition);
            // Duplicates are a policy decision, not validation failures. This
            // lets skip/update imports proceed while reject remains explicit.
            if ($key !== '' && isset($seen[$key])) { $duplicate++; $duplicateRows[] = $index + 2; }
            $seen[$key] = true;
            if ($existing($module, $row)) { $duplicate++; $duplicateRows[] = $index + 2; }
            if ($rowErrors) { $errors[] = ['row' => $index + 2, 'identifier' => $key, 'errors' => $rowErrors, 'message' => implode('; ', array_column($rowErrors, 'message'))]; $invalid++; }
        }
        return ['counts' => ['total' => count($rows), 'valid' => count($rows) - $invalid, 'invalid' => $invalid, 'duplicate' => $duplicate], 'errors' => $errors, 'duplicateRows' => array_values(array_unique($duplicateRows))];
    }

    private function key(string $module, array $row, array $definition): string
    {
        if ($module === 'regions') return mb_strtolower((string) ($row['name'] ?? '').'|'.(string) ($row['country_code'] ?? ''));
        return mb_strtolower((string) ($row[$definition['unique'][0]] ?? ''));
    }
}
