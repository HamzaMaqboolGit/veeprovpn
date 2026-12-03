<?php

namespace Tests\Feature;

use Tests\TestCase;

class VeeproRuntimeConfigurationTest extends TestCase
{
    public function test_production_database_configuration_is_mysql_only(): void
    {
        $connections = config('database.connections');

        $this->assertArrayHasKey('mysql', $connections);
        $this->assertSame('mysql', $connections['mysql']['driver']);
        $this->assertArrayNotHasKey('mariadb', $connections);
        $this->assertArrayNotHasKey('url', $connections['mysql']);
    }

    public function test_smtp_configuration_supports_hostinger_environment_fields(): void
    {
        $smtp = config('mail.mailers.smtp');

        $this->assertSame('smtp', $smtp['transport']);
        $this->assertArrayHasKey('host', $smtp);
        $this->assertArrayHasKey('port', $smtp);
        $this->assertArrayHasKey('username', $smtp);
        $this->assertArrayHasKey('password', $smtp);
    }
}
