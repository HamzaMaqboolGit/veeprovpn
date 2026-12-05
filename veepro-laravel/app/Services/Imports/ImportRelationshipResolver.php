<?php

namespace App\Services\Imports;

use Illuminate\Support\Facades\DB;

final class ImportRelationshipResolver
{
    public function resolve(string $module, array $row, array &$cache = [], bool $createMissingReferences = false): array
    {
        if (in_array($module, ['regions', 'locations'], true)) {
            $countryCode = strtoupper(trim((string) ($row['country_code'] ?? '')));
            $country = $cache['countries'][$countryCode] ??= DB::table('Country')->where('code', $countryCode)->first();
            if (!$country) return [null, ['field' => 'country_code', 'value' => $countryCode, 'message' => "Country code {$countryCode} was not found."]];
            $row['countryId'] = $country->id;
            unset($row['country_code']);
            if ($module === 'locations') {
                $regionName = trim((string) ($row['region_name'] ?? ''));
                $key = $country->id.'|'.mb_strtolower($regionName);
                $region = $cache['regions'][$key] ??= DB::table('Region')->where('countryId', $country->id)->whereRaw('LOWER(name) = ?', [mb_strtolower($regionName)])->first();
                if (!$region && $createMissingReferences) {
                    $region = (object) ['id' => (string) \Illuminate\Support\Str::uuid(), 'name' => $regionName, 'countryId' => $country->id];
                    DB::table('Region')->insert(['id' => $region->id, 'name' => $regionName, 'countryId' => $country->id]);
                    $cache['regions'][$key] = $region;
                }
                if (!$region) return [null, ['field' => 'region_name', 'value' => $regionName, 'message' => "Region {$regionName} was not found for country {$countryCode}."]];
                $row['regionId'] = $region->id;
                unset($row['region_name']);
            }
        }
        if ($module === 'proxy-servers') {
            $code = trim((string) ($row['location_code'] ?? ''));
            $location = $cache['locations'][$code] ??= DB::table('Location')->where('code', $code)->first();
            if (!$location) return [null, ['field' => 'location_code', 'value' => $code, 'message' => "Location code {$code} was not found."]];
            $row['locationId'] = $location->id;
            unset($row['location_code']);
        }
        if ($module === 'coupon-codes' && isset($row['package_slugs']) && $row['package_slugs'] !== '') {
            $slugs = array_values(array_filter(array_map('trim', preg_split('/[,|]+/', (string) $row['package_slugs']) ?: [])));
            $packages = DB::table('Package')->whereIn('slug', $slugs)->pluck('id', 'slug');
            $missing = array_values(array_diff($slugs, $packages->keys()->all()));
            if ($missing) return [null, ['field' => 'package_slugs', 'value' => implode(', ', $missing), 'message' => 'One or more package slugs were not found.']];
            $row['packageIds'] = json_encode($packages->values()->all(), JSON_THROW_ON_ERROR);
            unset($row['package_slugs']);
        }
        return [$row, null];
    }
}
