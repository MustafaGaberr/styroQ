<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class ShopProductTemplateTest extends TestCase
{
    public function test_blade_compiles_product_json_ld_as_php(): void
    {
        $template = file_get_contents(resource_path('views/web/shop/product.blade.php'));
        $compiled = Blade::compileString($template);

        token_get_all($compiled, TOKEN_PARSE);

        $this->assertStringContainsString('"\\x40context" => "https://schema.org"', $compiled);
    }
}
