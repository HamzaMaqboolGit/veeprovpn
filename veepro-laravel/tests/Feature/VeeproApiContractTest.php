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
            'GET api/v1/auth/me',
            'GET api/v1/auth/usage',
            'GET api/v1/auth/connection',
            'POST api/v1/auth/connection/disconnect',
            'GET api/v1/auth/entitlements',
            'GET api/v1/auth/favorites',
            'POST api/v1/auth/favorites',
            'DELETE api/v1/auth/favorites/{locationId}',
            'GET api/v1/packages',
            'GET api/v1/countries',
            'GET api/v1/regions',
            'GET api/v1/locations',
            'GET api/v1/config/public',
            'GET api/v1/features',
            'GET api/v1/campaigns/active',
            'POST api/v1/campaigns/events',
            'POST api/v1/feedback',
            'POST api/v1/support-tickets',
            'POST api/v1/payments/stripe/webhook',
            'GET api/v1/admin/dashboard',
            'GET api/v1/admin/settings',
            'POST api/v1/admin/settings/batch',
            'GET api/v1/admin/users',
            'GET api/v1/admin/admin-users',
            'GET api/v1/admin/proxy-servers',
            'GET api/v1/admin/subscriptions',
            'GET api/v1/admin/email-templates',
            'POST api/v1/admin/email/test-connection',
            'POST api/v1/admin/email/send-test',
            'GET api/v1/admin/audit-logs',
            'POST api/v1/admin/support-tickets/{id}/messages',
        ];

        foreach ($required as $route) {
            $this->assertContains($route, $registered, 'Missing API contract route: '.$route);
        }
    }
}
