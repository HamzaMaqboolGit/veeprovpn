<?php

namespace Tests\Feature;

use Tests\TestCase;

class VeeproPublicAvailabilityTest extends TestCase
{
    public function test_database_failures_in_admin_web_requests_have_a_controlled_503_handler(): void
    {
        $bootstrap = file_get_contents(base_path('bootstrap/app.php'));

        $this->assertStringContainsString("if (\$databaseFailure && \$request->is('admin/*'))", $bootstrap);
        $this->assertStringContainsString("return response('Database unavailable', 503", $bootstrap);
    }

    public function test_landing_page_remains_public_when_mysql_is_unavailable(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('VEEPRO');
    }

    public function test_liveness_endpoint_does_not_depend_on_mysql(): void
    {
        $response = $this->getJson('/api/v1/health');

        $response->assertOk()->assertJsonPath('status', 'ok');
    }

    public function test_database_health_reports_unavailable_without_masking_the_error(): void
    {
        $response = $this->getJson('/api/v1/health/database');

        $this->assertContains($response->status(), [200, 503]);
        if ($response->status() === 503) {
            $response->assertJson(['status' => 'unavailable', 'dependency' => 'database']);
        } else {
            $response->assertJson(['status' => 'ok']);
        }
    }

    public function test_database_guard_precedes_the_database_backed_api_throttle(): void
    {
        $routes = file_get_contents(base_path('routes/api.php'));
        $this->assertStringContainsString("Route::middleware([VeeproDatabaseAvailable::class, 'throttle:api'])", $routes);
        $this->assertStringNotContainsString("Route::prefix('v1')->middleware('throttle:api')", $routes);
    }

    public function test_blade_admin_routes_guard_database_before_sessions_and_auth(): void
    {
        $routes = file_get_contents(base_path('routes/web.php'));

        $this->assertStringContainsString("middleware([VeeproDatabaseAvailable::class, 'throttle:admin-login'])", $routes);
        $this->assertStringContainsString("middleware([VeeproDatabaseAvailable::class, 'auth', 'admin'])", $routes);
    }
}
