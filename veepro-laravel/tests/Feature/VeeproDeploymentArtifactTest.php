<?php

namespace Tests\Feature;

use Tests\TestCase;

class VeeproDeploymentArtifactTest extends TestCase
{
    public function test_public_php_entrypoint_and_rewrite_rules_are_present(): void
    {
        $entrypoint = file_get_contents(base_path('public/index.php'));
        $htaccess = file_get_contents(base_path('public/.htaccess'));

        $this->assertStringContainsString("require __DIR__.'/../vendor/autoload.php'", $entrypoint);
        $this->assertStringContainsString('$app->handleRequest(Request::capture())', $entrypoint);
        $this->assertStringContainsString('RewriteRule ^ index.php [L]', $htaccess);
        $this->assertStringContainsString('HTTP_AUTHORIZATION', $htaccess);
    }

    public function test_compiled_assets_are_committed_for_php_only_deployment(): void
    {
        $manifestPath = base_path('public/build/manifest.json');
        $this->assertFileExists($manifestPath);
        $manifest = json_decode((string) file_get_contents($manifestPath), true);

        $this->assertIsArray($manifest);
        $this->assertNotEmpty($manifest);
        foreach ($manifest as $asset) {
            $this->assertFileExists(base_path('public/build/'.ltrim((string) ($asset['file'] ?? ''), '/')));
        }
    }

    public function test_hostinger_metadata_targets_php_public_document_root(): void
    {
        $metadataPath = base_path('.hostinger/site.json');
        $this->assertFileExists($metadataPath);
        $metadata = json_decode((string) file_get_contents($metadataPath), true, 512, JSON_THROW_ON_ERROR);

        $this->assertSame('veeprovpn.store', $metadata['domain']);
        $this->assertSame('php', $metadata['type']);
        $this->assertSame('public', $metadata['document_root']);
    }

    public function test_production_environment_template_uses_individual_mysql_fields(): void
    {
        $environment = file_get_contents(base_path('.env.example'));

        foreach (['DB_CONNECTION=mysql', 'DB_HOST=', 'DB_PORT=', 'DB_DATABASE=', 'DB_USERNAME=', 'DB_PASSWORD=', 'APP_DEBUG=false', 'SESSION_DRIVER=database', 'CACHE_STORE=database'] as $required) {
            $this->assertStringContainsString($required, $environment);
        }

        $this->assertStringNotContainsString('DATABASE_URL=', $environment);
        $this->assertStringNotContainsString('DATABASE_ADMIN_URL=', $environment);
    }

    public function test_database_check_requires_native_pdo_and_laravel_queries(): void
    {
        $command = file_get_contents(base_path('app/Console/Commands/VeeproDbCheck.php'));

        $this->assertStringContainsString("\$nativeConnection = (\$result['native_pdo']['connection'] ?? false) === true", $command);
        $this->assertStringContainsString("if (\$nativeConnection && \$result['connection']", $command);
        $this->assertStringContainsString('native PDO, Laravel query, schema, and system settings must all pass', $command);
    }

    public function test_hostinger_scheduler_processes_bounded_database_queue_runs(): void
    {
        $consoleRoutes = file_get_contents(base_path('routes/console.php'));

        $this->assertStringContainsString("Schedule::command('veepro:queue')->everyMinute()->withoutOverlapping()", $consoleRoutes);
    }

    public function test_fresh_sql_contains_every_legacy_prisma_table_and_framework_support_table(): void
    {
        $prisma = file_get_contents(base_path('../packages/database/prisma/schema.prisma'));
        $sql = file_get_contents(base_path('database/sql/VEEPRO-database-schema.sql'));
        preg_match_all('/^model\s+(\w+)\s*\{/m', (string) $prisma, $models);
        preg_match_all('/^CREATE TABLE(?: IF NOT EXISTS)? `([^`]+)`/m', (string) $sql, $tables);

        $this->assertSame([], array_values(array_diff($models[1] ?? [], $tables[1] ?? [])));
        foreach (['sessions', 'personal_access_tokens', 'cache', 'jobs'] as $supportTable) {
            $this->assertContains($supportTable, $tables[1] ?? []);
        }
    }
}
