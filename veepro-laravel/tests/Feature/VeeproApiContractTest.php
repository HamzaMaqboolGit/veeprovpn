<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class VeeproApiContractTest extends TestCase
{
    /**
     * These are the paths used by the existing extension/admin client and the
     * legacy NestJS controllers. The test intentionally checks routing only;
     * database and third-party integration tests require an authorized test DB.
     */
    public function test_legacy_api_contract_routes_remain_registered(): void
    {
        $registered = [];
        foreach (Route::getRoutes() as $route) {
            foreach ($route->methods() as $method) {
                $registered[] = $method.' '.$route->uri();
            }
        }

        $required = [
            'GET api/v1/health',
            'GET api/v1/health/database',
            'POST api/v1/auth/register',
            'POST api/v1/auth/login',
            'POST api/v1/auth/guest',
            'POST api/v1/auth/refresh',
            'POST api/v1/auth/logout',
            'POST api/v1/auth/forgot-password',
            'POST api/v1/auth/reset-password',
            'POST api/v1/auth/verify-email',
            'POST api/v1/auth/resend-verification',
            'POST api/v1/auth/checkout',
            'GET api/v1/auth/me',
            'POST api/v1/auth/me',
            'PUT api/v1/auth/profile',
            'POST api/v1/auth/change-password',
            'POST api/v1/auth/logout-all',
            'POST api/v1/auth/delete-account',
            'GET api/v1/auth/sessions',
            'POST api/v1/auth/sessions/{id}/revoke',
            'POST api/v1/auth/subscription/cancel',
            'POST api/v1/auth/subscription/change',
            'GET api/v1/auth/usage',
            'GET api/v1/auth/connection',
            'POST api/v1/auth/connection/connect',
            'POST api/v1/auth/connection/disconnect',
            'GET api/v1/auth/entitlements',
            'GET api/v1/auth/favorites',
            'POST api/v1/auth/favorites',
            'DELETE api/v1/auth/favorites/{locationId}',
            'GET api/v1/auth/notifications',
            'GET api/v1/auth/notifications/unread-count',
            'POST api/v1/auth/notifications/read',
            'GET api/v1/auth/invoices',
            'GET api/v1/auth/invoices/{id}/receipt',
            'GET api/v1/packages',
            'POST api/v1/packages',
            'PUT api/v1/packages/{id}',
            'DELETE api/v1/packages/{id}',
            'POST api/v1/packages/{id}/duplicate',
            'POST api/v1/packages/{id}/activate',
            'POST api/v1/packages/{id}/deactivate',
            'GET api/v1/countries',
            'GET api/v1/regions',
            'GET api/v1/locations',
            'GET api/v1/admin/locations',
            'POST api/v1/locations',
            'PUT api/v1/locations/{id}',
            'DELETE api/v1/locations/{id}',
            'GET api/v1/config/public',
            'GET api/v1/features',
            'GET api/v1/notifications',
            'GET api/v1/campaigns/active',
            'POST api/v1/campaigns/events',
            'POST api/v1/feedback',
            'POST api/v1/support-tickets',
            'POST api/v1/payments/stripe/webhook',
            'GET api/v1/admin/dashboard',
            'GET api/v1/admin/settings',
            'POST api/v1/admin/settings',
            'POST api/v1/admin/settings/batch',
            'POST api/v1/admin/settings/stripe/test',
            'GET api/v1/admin/infrastructure',
            'GET api/v1/admin/health',
            'GET api/v1/admin/usage',
            'GET api/v1/admin/backups',
            'POST api/v1/admin/backups',
            'DELETE api/v1/admin/backups/{name}',
            'GET api/v1/admin/users',
            'POST api/v1/admin/users',
            'PUT api/v1/admin/users/{id}',
            'DELETE api/v1/admin/users/{id}',
            'GET api/v1/admin/admin-users',
            'POST api/v1/admin/admin-users',
            'PUT api/v1/admin/admin-users/{id}',
            'DELETE api/v1/admin/admin-users/{id}',
            'GET api/v1/admin/proxy-servers',
            'POST api/v1/admin/proxy-servers',
            'PUT api/v1/admin/proxy-servers/{id}',
            'DELETE api/v1/admin/proxy-servers/{id}',
            'GET api/v1/admin/subscriptions',
            'POST api/v1/admin/subscriptions/{id}/change',
            'POST api/v1/admin/subscriptions/{id}/cancel',
            'POST api/v1/admin/subscriptions/{id}/resume',
            'GET api/v1/admin/payments',
            'GET api/v1/admin/features',
            'POST api/v1/admin/features',
            'PUT api/v1/admin/features/{id}',
            'DELETE api/v1/admin/features/{id}',
            'GET api/v1/admin/notifications',
            'POST api/v1/admin/notifications',
            'PUT api/v1/admin/notifications/{id}',
            'DELETE api/v1/admin/notifications/{id}',
            'GET api/v1/admin/campaigns',
            'POST api/v1/admin/campaigns',
            'PUT api/v1/admin/campaigns/{id}',
            'DELETE api/v1/admin/campaigns/{id}',
            'GET api/v1/admin/campaigns/{id}/analytics',
            'GET api/v1/admin/popup-templates',
            'POST api/v1/admin/popup-templates',
            'PUT api/v1/admin/popup-templates/{id}',
            'DELETE api/v1/admin/popup-templates/{id}',
            'POST api/v1/admin/popup-templates/{id}/duplicate',
            'POST api/v1/admin/popup-templates/{id}/activate',
            'POST api/v1/admin/popup-templates/{id}/deactivate',
            'GET api/v1/admin/coupons',
            'POST api/v1/admin/coupons',
            'PUT api/v1/admin/coupons/{id}',
            'DELETE api/v1/admin/coupons/{id}',
            'GET api/v1/admin/email-templates',
            'POST api/v1/admin/email-templates',
            'PUT api/v1/admin/email-templates/{id}',
            'DELETE api/v1/admin/email-templates/{id}',
            'POST api/v1/admin/email-templates/{id}/restore',
            'POST api/v1/admin/email-templates/{id}/preview',
            'POST api/v1/admin/email-templates/{id}/send-test',
            'GET api/v1/admin/email-delivery-logs',
            'POST api/v1/admin/email/test-connection',
            'POST api/v1/admin/email/send-test',
            'GET api/v1/admin/audit-logs',
            'GET api/v1/admin/feedback',
            'PUT api/v1/admin/feedback/{id}',
            'GET api/v1/admin/roles',
            'POST api/v1/admin/roles',
            'PUT api/v1/admin/roles/{id}',
            'DELETE api/v1/admin/roles/{id}',
            'PUT api/v1/admin/roles/{id}/permissions',
            'GET api/v1/admin/permissions',
            'POST api/v1/admin/support-tickets/{id}/messages',
            'GET api/v1/admin/support-tickets',
            'POST api/v1/admin/support-tickets',
            'PUT api/v1/admin/support-tickets/{id}',
            'DELETE api/v1/admin/support-tickets/{id}',
            'GET api/v1/admin/guest-accounts',
            'GET api/v1/admin/devices',
            'GET api/v1/admin/invoices',
            'GET api/v1/admin/refunds',
            'GET api/v1/admin/proxy-sessions',
            'GET api/v1/admin/server-health',
            'GET api/v1/admin/bandwidth-usage',
            'GET api/v1/admin/usage-records',
            'GET api/v1/admin/usage-quotas',
            'GET api/v1/admin/user-notifications',
            'GET api/v1/admin/user-preferences',
            'GET api/v1/admin/campaign-events',
            'GET api/v1/admin/coupon-redemptions',
            'GET api/v1/admin/login-attempts',
            'GET api/v1/admin/background-jobs',
            'GET api/v1/admin/scheduled-jobs',
            'GET api/v1/admin/rate-limit-records',
            'GET api/v1/admin/stripe-webhook-events',
            'GET api/v1/admin/countries',
            'GET api/v1/admin/regions',
        ];

        $webhookRoute = collect(Route::getRoutes()->getRoutes())
            ->first(fn ($route) => $route->uri() === 'api/v1/payments/stripe/webhook' && in_array('POST', $route->methods(), true));
        $apiRouteCount = collect(Route::getRoutes()->getRoutes())
            ->filter(fn ($route) => str_starts_with($route->uri(), 'api/v1/'))
            ->count();
        $this->assertSame(162, $apiRouteCount, 'The documented Laravel API route surface has drifted.');
        $this->assertNotNull($webhookRoute);
        $this->assertContains(
            \App\Http\Middleware\VeeproDatabaseAvailable::class,
            $webhookRoute->gatherMiddleware(),
            'Stripe webhook must return a retryable 503 when MySQL is unavailable.'
        );

        foreach ($required as $route) {
            $this->assertContains($route, $registered, 'Missing API contract route: '.$route);
        }
    }

    public function test_admin_catalog_resources_preserve_legacy_listing_order_and_popup_counts(): void
    {
        $controller = file_get_contents(base_path('app/Http/Controllers/Api/V1/AdminController.php'));

        $this->assertStringContainsString("DB::table('Campaign')->orderByDesc('priority')->orderByDesc('createdAt')", $controller);
        $this->assertStringContainsString("DB::table('PopupTemplate')->orderByDesc('active')->orderByDesc('updatedAt')", $controller);
        $this->assertStringContainsString("\$row->_count = (object) ['campaigns'", $controller);
        $this->assertStringContainsString("DB::table('Coupon')->orderByDesc('createdAt')", $controller);
    }

    public function test_campaign_and_popup_writes_have_legacy_validation_guards(): void
    {
        $controller = file_get_contents(base_path('app/Http/Controllers/Api/V1/AdminController.php'));

        $this->assertStringContainsString('validateCampaignPayload($request)', $controller);
        $this->assertStringContainsString('validatePopupTemplatePayload($request)', $controller);
        $this->assertStringContainsString('Campaign colors must be six-digit hex values', $controller);
        $this->assertStringContainsString('Popup template configuration must be an object', $controller);
    }
}
