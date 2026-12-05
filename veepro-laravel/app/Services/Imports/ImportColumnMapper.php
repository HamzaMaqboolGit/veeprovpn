<?php

namespace App\Services\Imports;

final class ImportColumnMapper
{
    public function auto(array $headers, array $fields): array
    {
        $aliases = [
            'country_code' => ['country', 'countrycode', 'country_iso', 'iso_code'],
            'region_name' => ['region', 'regionname'],
            'location_code' => ['location', 'locationcode'],
            'ipAddress' => ['ip', 'ip_address'],
            'displayOrder' => ['display_order', 'sort_order'],
            'package_slugs' => ['packages', 'package_codes'],
        ];
        $mapping = [];
        foreach ($fields as $field) {
            $candidates = array_merge([$field, strtolower($field)], $aliases[$field] ?? []);
            $mapping[$field] = collect($candidates)->first(fn (string $candidate) => in_array($candidate, $headers, true));
        }
        return $mapping;
    }

    public function normalise(array $mapping, array $headers, array $fields): array
    {
        $out = [];
        foreach ($fields as $field) {
            $candidate = $mapping[$field] ?? null;
            $out[$field] = $candidate !== null && in_array($candidate, $headers, true) ? $candidate : null;
        }
        return $out;
    }

    public function rows(array $rows, array $mapping, array $fields): array
    {
        return array_map(static function (array $row) use ($mapping, $fields): array {
            $out = [];
            foreach ($fields as $field) $out[$field] = ($mapping[$field] ?? null) !== null ? ($row[$mapping[$field]] ?? null) : null;
            return $out;
        }, $rows);
    }
}
