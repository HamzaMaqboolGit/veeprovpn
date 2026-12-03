<?php

namespace Tests\Feature;

use App\Http\Middleware\EnsureAdmin;
use Illuminate\Http\Request;
use ReflectionMethod;
use Tests\TestCase;

class VeeproAdminAuthorizationTest extends TestCase
{
    public function test_legacy_admin_resource_aliases_are_preserved(): void
    {
        $middleware = new EnsureAdmin();
        $method = new ReflectionMethod($middleware, 'resourceFor');
        $method->setAccessible(true);

        $cases = [
            ['/api/v1/admin/proxy-servers', 'servers'],
            ['/api/v1/admin/support-tickets', 'support'],
            ['/api/v1/admin/email-templates', 'email_templates'],
            ['/api/v1/admin/admin-users', 'admin_users'],
            ['/admin/module/roles-permissions', 'roles'],
            ['/admin/module/email-smtp', 'settings'],
            ['/api/v1/admin/settings', 'settings'],
        ];

        foreach ($cases as [$path, $expected]) {
            $request = Request::create($path, 'GET');
            $this->assertSame($expected, $method->invoke($middleware, $request), $path);
        }
    }

    public function test_admin_routes_keep_permission_middleware(): void
    {
        $adminRoutes = collect(\Illuminate\Support\Facades\Route::getRoutes()->getRoutes())
            ->filter(fn ($route) => str_starts_with($route->uri(), 'api/v1/admin/'));

        $this->assertNotEmpty($adminRoutes);
        foreach ($adminRoutes as $route) {
            $this->assertContains('admin', $route->gatherMiddleware(), $route->uri());
        }
    }
}
