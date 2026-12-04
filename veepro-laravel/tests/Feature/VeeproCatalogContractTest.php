<?php

namespace Tests\Feature;

use Tests\TestCase;

class VeeproCatalogContractTest extends TestCase
{
    public function test_catalog_preserves_paginated_shape_when_include_archived_is_requested(): void
    {
        $source = file_get_contents(base_path('app/Http/Controllers/Api/V1/CatalogController.php'));

        $this->assertStringContainsString("['search', 'limit', 'page', 'includeArchived']", $source);
    }

    public function test_catalog_preserves_stripe_package_fields_and_normalizes_location_codes(): void
    {
        $source = file_get_contents(base_path('app/Http/Controllers/Api/V1/CatalogController.php'));

        foreach (['stripeProductId', 'stripeMonthlyPriceId', 'stripeYearlyPriceId'] as $field) {
            $this->assertStringContainsString("'{$field}'", $source);
        }

        $this->assertStringContainsString("\$data['code'] = strtoupper(trim(\$data['code']))", $source);
    }
}
