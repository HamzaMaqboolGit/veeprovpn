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
}
