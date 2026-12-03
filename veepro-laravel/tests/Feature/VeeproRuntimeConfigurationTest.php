<?php

namespace Tests\Feature;

use Tests\TestCase;

class VeeproRuntimeConfigurationTest extends TestCase
{
    public function test_production_database_configuration_is_mysql_only(): void
    {
        $connections = config('database.connections');

        $this->assertArrayHasKey('mysql', $connections);
        $this->assertArrayHasKey('mariadb', $connections);
        $this->assertSame('mysql', $connections['mysql']['driver']);
        $this->assertArrayNotHasKey('url', $connections['mysql']);
    }
}
