<?php

namespace App\Services\Imports;

use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * The single allow-list for administrator imports. Sensitive/system-managed
 * modules deliberately do not appear here.
 */
final class ImportDefinitionRegistry
{
    private const DEFINITIONS = [
        'countries' => ['table' => 'Country', 'fields' => ['code', 'name', 'flag', 'enabled'], 'required' => ['code', 'name'], 'unique' => ['code']],
        'regions' => ['table' => 'Region', 'fields' => ['name', 'country_code'], 'required' => ['name', 'country_code'], 'unique' => ['name', 'country_code']],
        'locations' => ['table' => 'Location', 'fields' => ['name', 'city', 'code', 'country_code', 'region_name', 'enabled', 'displayOrder'], 'required' => ['name', 'city', 'code', 'country_code', 'region_name'], 'unique' => ['code']],
        'proxy-servers' => ['table' => 'ProxyServer', 'fields' => ['identifier', 'name', 'hostname', 'ipAddress', 'port', 'protocol', 'username', 'password', 'capacity', 'enabled', 'maintenance', 'location_code'], 'required' => ['identifier', 'name', 'hostname', 'port', 'protocol', 'location_code'], 'unique' => ['identifier'], 'secretFields' => ['password']],
        'packages' => ['table' => 'Package', 'fields' => ['name', 'slug', 'description', 'monthlyPrice', 'yearlyPrice', 'currency', 'bandwidthBytes', 'unlimitedBandwidth', 'deviceLimit', 'active', 'popular', 'displayOrder'], 'required' => ['name', 'slug', 'monthlyPrice', 'yearlyPrice'], 'unique' => ['slug']],
        'feature-manager' => ['table' => 'Feature', 'fields' => ['key', 'name', 'enabled'], 'required' => ['key', 'name'], 'unique' => ['key']],
        'coupon-codes' => ['table' => 'Coupon', 'fields' => ['name', 'code', 'discountType', 'discountValue', 'currency', 'package_slugs', 'billingCycles', 'startsAt', 'expiresAt', 'maxRedemptions', 'maxPerCustomer', 'firstTimeOnly', 'duration', 'active'], 'required' => ['name', 'code', 'discountValue', 'startsAt'], 'unique' => ['code']],
    ];

    public function supports(string $module): bool
    {
        return isset(self::DEFINITIONS[$module]);
    }

    public function get(string $module): array
    {
        if (!$this->supports($module)) {
            throw new NotFoundHttpException('Bulk import is not enabled for this module.');
        }

        return self::DEFINITIONS[$module];
    }

    public function modules(): array
    {
        return array_keys(self::DEFINITIONS);
    }
}
