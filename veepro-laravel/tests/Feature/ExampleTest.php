<?php

namespace Tests\Feature;

// use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * A basic test example.
     */
    public function test_the_application_returns_a_successful_response(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
    }

    public function test_process_health_does_not_require_database(): void
    {
        $this->getJson('/api/v1/health')->assertOk()->assertJsonPath('status', 'ok');
    }

    public function test_database_dependent_api_returns_503_when_mysql_is_unavailable(): void
    {
        $this->getJson('/api/v1/packages')
            ->assertStatus(503)
            ->assertJsonPath('status', 'unavailable')
            ->assertJsonPath('dependency', 'database');
    }

    public function test_database_health_endpoint_reports_unavailable_without_leaking_credentials(): void
    {
        $response = $this->getJson('/api/v1/health/database');

        $response->assertStatus(503)
            ->assertJsonPath('status', 'unavailable')
            ->assertJsonPath('dependency', 'database');
        $this->assertStringNotContainsString('password', strtolower($response->getContent()));
    }
}
