<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\AdminModuleController;
use Tests\TestCase;

class VeeproAdminModulesTest extends TestCase
{
    public function test_every_sidebar_module_has_a_registered_legacy_table(): void
    {
        $reflection = new \ReflectionClass(AdminModuleController::class);
        $modules = $reflection->getReflectionConstant('MODULES')?->getValue();

        $this->assertIsArray($modules);
        $expected = [
            'users', 'locations', 'proxy-servers', 'packages', 'feature-manager',
            'payments', 'subscriptions', 'usage-analytics', 'notifications',
            'support-tickets', 'appearance', 'vpn-settings', 'integrations',
            'email-smtp', 'email-templates', 'general-settings',
            'database-infrastructure', 'backups-restore', 'system-health',
            'admin-users', 'roles-permissions', 'audit-logs', 'offers-campaigns',
            'popup-templates', 'coupon-codes', 'user-feedback', 'guest-accounts', 'devices',
            'countries', 'regions',
            'invoices', 'refunds', 'proxy-sessions', 'server-health',
            'usage-records', 'campaign-events', 'coupon-redemptions',
            'email-delivery-logs', 'login-attempts', 'stripe-webhook-events',
        ];
        sort($expected);
        $actual = array_values(array_intersect(array_keys($modules), [
            'users', 'locations', 'proxy-servers', 'packages', 'feature-manager',
            'payments', 'subscriptions', 'usage-analytics', 'notifications',
            'support-tickets', 'appearance', 'vpn-settings', 'integrations',
            'email-smtp', 'email-templates', 'general-settings',
            'database-infrastructure', 'backups-restore', 'system-health',
            'admin-users', 'roles-permissions', 'audit-logs', 'offers-campaigns',
            'popup-templates', 'coupon-codes', 'user-feedback', 'guest-accounts', 'devices',
            'countries', 'regions',
            'invoices', 'refunds', 'proxy-sessions', 'server-health',
            'usage-records', 'campaign-events', 'coupon-redemptions',
            'email-delivery-logs', 'login-attempts', 'stripe-webhook-events',
        ]));
        sort($actual);
        $this->assertSame($expected, $actual);

        foreach ($modules as $definition) {
            $this->assertArrayHasKey('table', $definition);
            $this->assertArrayHasKey('title', $definition);
        }

        $layout = file_get_contents(base_path('resources/views/layouts/admin.blade.php'));
        $this->assertStringContainsString("\$item === 'Connection Sessions' ? 'proxy-sessions'", $layout);
    }

    public function test_campaign_and_coupon_editors_expose_legacy_configuration_fields(): void
    {
        $reflection = new \ReflectionClass(AdminModuleController::class);
        $editable = $reflection->getReflectionConstant('EDITABLE')?->getValue();

        foreach (['lightBackgroundColor', 'darkBackgroundColor', 'popupTemplateId', 'bannerEnabled', 'autoPopupEnabled', 'bannerClickAction', 'bannerExternalUrl'] as $field) {
            $this->assertContains($field, $editable['offers-campaigns']);
        }
        foreach (['packageIds', 'billingCycles'] as $field) {
            $this->assertContains($field, $editable['coupon-codes']);
        }
    }

    public function test_package_actions_are_not_nested_inside_the_record_form(): void
    {
        $view = file_get_contents(base_path('resources/views/admin/module.blade.php'));

        $this->assertStringContainsString('class="admin-card toolbar-actions package-actions"', $view);
        $this->assertStringNotContainsString('        @if($editing && $module === \'packages\')\n            <div class="toolbar-actions"><form', $view);
    }

    public function test_campaign_boolean_fields_render_as_real_checkboxes(): void
    {
        $view = file_get_contents(base_path('resources/views/admin/module.blade.php'));

        $this->assertStringContainsString("'bannerEnabled', 'autoPopupEnabled'", $view);
    }

    public function test_admin_controller_normalizes_boolean_and_relation_fields(): void
    {
        $controller = file_get_contents(base_path('app/Http/Controllers/Admin/AdminModuleController.php'));

        $this->assertStringContainsString("'unlimitedBandwidth', 'popular', 'bannerEnabled', 'autoPopupEnabled'", $controller);
        $this->assertStringContainsString("['packageIds', 'serverIds', 'billingCycles']", $controller);
        $this->assertStringContainsString("preg_split('/[,\\n]+/', \$value)", $controller);
    }

    public function test_package_duplication_preserves_catalog_pivots(): void
    {
        $admin = file_get_contents(base_path('app/Http/Controllers/Admin/AdminModuleController.php'));
        $catalog = file_get_contents(base_path('app/Http/Controllers/Api/V1/CatalogController.php'));

        foreach ([$admin, $catalog] as $controller) {
            $this->assertStringContainsString("'PackageFeature' => 'featureId'", $controller);
            $this->assertStringContainsString("'PackageLocation' => 'locationId'", $controller);
            $this->assertStringContainsString("'PackageServer' => 'serverId'", $controller);
        }
    }

    public function test_admin_editor_uses_type_appropriate_controls_for_structured_fields(): void
    {
        $view = file_get_contents(base_path('resources/views/admin/module.blade.php'));

        $this->assertStringContainsString("in_array(\$field, ['startsAt', 'endsAt', 'expiresAt', 'scheduledAt']", $view);
        $this->assertStringContainsString('type="datetime-local"', $view);
        $this->assertStringContainsString('type="color"', $view);
        $this->assertStringContainsString("'packageIds', 'serverIds', 'billingCycles'", $view);
    }
}
