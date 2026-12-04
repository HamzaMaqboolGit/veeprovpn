<?php

namespace Tests\Feature;

use Tests\TestCase;

class VeeproSchemaWriteCompatibilityTest extends TestCase
{
    public function test_notification_admin_writes_match_the_legacy_schema(): void
    {
        $schema = file_get_contents(base_path('database/sql/VEEPRO-database-schema.sql'));
        preg_match('/CREATE TABLE `Notification` \((.*?)\n\) DEFAULT/s', (string) $schema, $match);

        $this->assertNotEmpty($match[1] ?? null);
        $this->assertStringContainsString('`createdAt`', $match[1]);
        $this->assertStringNotContainsString('`updatedAt`', $match[1]);

        $controller = file_get_contents(base_path('app/Http/Controllers/Api/V1/AdminController.php'));
        $this->assertStringContainsString('$resource !== \'notifications\'', $controller);
    }

    public function test_proxy_password_is_removed_from_sql_payload_after_encryption(): void
    {
        $controller = file_get_contents(base_path('app/Http/Controllers/Api/V1/AdminController.php'));

        $this->assertGreaterThanOrEqual(2, substr_count($controller, "unset(\$payload['password']);"));
        $this->assertStringContainsString("'passwordEncrypted'", $controller);
    }

    public function test_blade_admin_archives_production_resources_instead_of_deleting_them(): void
    {
        $controller = file_get_contents(base_path('app/Http/Controllers/Admin/AdminModuleController.php'));

        $this->assertStringContainsString("if (\$module === 'packages')", $controller);
        $this->assertStringContainsString("if (\$module === 'proxy-servers')", $controller);
        $this->assertStringContainsString("if (\$module === 'coupon-codes')", $controller);
        $this->assertStringContainsString("'enabled' => false, 'maintenance' => true", $controller);
    }

    public function test_blade_package_editor_exposes_the_full_legacy_package_contract(): void
    {
        $controller = file_get_contents(base_path('app/Http/Controllers/Admin/AdminModuleController.php'));
        $view = file_get_contents(base_path('resources/views/admin/module.blade.php'));

        foreach (['bandwidthBytes', 'unlimitedBandwidth', 'deviceLimit', 'popular', 'displayOrder', 'stripeProductId', 'stripeMonthlyPriceId', 'stripeYearlyPriceId'] as $field) {
            $this->assertStringContainsString($field, $controller);
        }
        $this->assertStringContainsString("'unlimitedBandwidth', 'popular'", $view);
    }

    public function test_blade_location_editor_preserves_package_and_server_assignments(): void
    {
        $controller = file_get_contents(base_path('app/Http/Controllers/Admin/AdminModuleController.php'));
        $this->assertStringContainsString("'packageIds', 'serverIds'", $controller);
        $this->assertStringContainsString('syncLocationRelations', $controller);
        $this->assertStringContainsString('PackageLocation', $controller);
        $this->assertStringContainsString("where('locationId', \$locationId)->update(['locationId' => null])", $controller);
        $this->assertStringContainsString("\$request->has('packageIds')", $controller);
        $this->assertStringContainsString("\$request->has('serverIds')", $controller);
    }

    public function test_blade_package_editor_exposes_non_destructive_duplicate_and_active_actions(): void
    {
        $controller = file_get_contents(base_path('app/Http/Controllers/Admin/AdminModuleController.php'));
        $view = file_get_contents(base_path('resources/views/admin/module.blade.php'));
        $routes = file_get_contents(base_path('routes/web.php'));

        $this->assertStringContainsString('duplicatePackage', $controller);
        $this->assertStringContainsString("'active' => false", $controller);
        $this->assertStringContainsString('setPackageActive', $controller);
        $this->assertStringContainsString('module.package-duplicate', $routes);
        $this->assertStringContainsString('module.package-active', $routes);
        $this->assertStringContainsString('Duplicate package', $view);
    }
}
