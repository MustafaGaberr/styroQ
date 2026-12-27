<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Bootstrap\LoadConfiguration;
use Illuminate\Foundation\Bootstrap\SetRequestForConsole;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\View;
use Monolog\Handler\NullHandler;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Tests\TestCase;

#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
class Phase06ShoppingCartRefinementTest extends TestCase
{
    private string $locale = 'en';

    public function createApplication()
    {
        $app = require __DIR__.'/../../bootstrap/app.php';
        $app->afterBootstrapping(LoadConfiguration::class, function ($app) {
            $app['config']->set([
                'app.key' => 'base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA=',
                'app.url' => 'http://localhost',
                'app.debug' => false,
                'app.name' => 'StyroQ',
                'database.default' => 'sqlite',
                'database.connections.sqlite.url' => null,
                'database.connections.sqlite.database' => ':memory:',
                'session.driver' => 'array',
                'cache.default' => 'array',
                'debugbar.enabled' => false,
                'logging.default' => 'null',
                'logging.channels.json' => ['driver' => 'monolog', 'handler' => NullHandler::class],
            ]);
        });
        $app->afterBootstrapping(SetRequestForConsole::class, function ($app) {
            $app->instance('request', Request::create('http://localhost/'.$this->locale));
        });
        $app->make(Kernel::class)->bootstrap();

        return $app;
    }

    public static function locales(): array
    {
        return [['en'], ['ar']];
    }

    public function test_phase06_stylesheets_exist_are_mirrored_and_cache_busted(): void
    {
        $pairs = [
            'web_assets/css/phase06-shopping-cart.css',
            'web_assets/css/phase05-product-details.css',
            'web_assets/css/phase02-header-footer.css',
        ];

        foreach ($pairs as $rel) {
            $rootPath = base_path($rel);
            $publicPath = base_path('public/'.$rel);

            $this->assertFileExists($rootPath, $rel);
            $this->assertFileExists($publicPath, 'public/'.$rel);
            $this->assertSame(file_get_contents($rootPath), file_get_contents($publicPath), 'Mirror mismatch for '.$rel);
        }

        $appView = (string) file_get_contents(resource_path('views/web/layouts/app.blade.php'));
        $this->assertStringContainsString('phase02-header-footer.css?v=04', $appView);

        $productView = (string) file_get_contents(resource_path('views/web/shop/product.blade.php'));
        $this->assertStringContainsString('phase05-product-details.css?v=11', $productView);

        $cartView = (string) file_get_contents(resource_path('views/web/shop/cart.blade.php'));
        $this->assertStringContainsString('phase06-shopping-cart.css?v=01', $cartView);
    }

    public function test_related_products_translation_key_exists_in_en_and_ar(): void
    {
        $en = require base_path('lang/en/web.php');
        $ar = require base_path('lang/ar/web.php');

        $this->assertSame('Related Products', $en['related_products'] ?? null);
        $this->assertSame('منتجات ذات صلة', $ar['related_products'] ?? null);
    }

    #[DataProvider('locales')]
    public function test_guest_is_redirected_from_cart_to_login(string $locale): void
    {
        $this->prepareDatabase($locale, emptyCart: true);

        $response = $this->get('/'.$locale.'/cart');
        $response->assertRedirect(route('web.login.show'));
    }

    #[DataProvider('locales')]
    public function test_populated_cart_renders_refined_two_column_layout_and_preserves_contracts(string $locale): void
    {
        $user = $this->prepareDatabase($locale);
        $dir = $locale === 'ar' ? 'rtl' : 'ltr';

        $response = $this->actingAs($user)->get('/'.$locale.'/cart');
        $response->assertOk();

        // Scoped Phase 06 layout & direction
        $response->assertSee('web_assets/css/phase06-shopping-cart.css?v=01', false);
        $response->assertSee('class="page-title-wrap typo-white sq-cart-header" dir="'.$dir.'"', false);
        $response->assertSee('class="content-wrapper pad-none sq-cart-page" id="cart-app" dir="'.$dir.'"', false);

        // Two-column desktop grid + separate summary card
        $response->assertSee('class="sq-cart-grid"', false);
        $response->assertSee('class="sq-cart-items-card"', false);
        $response->assertSee('class="sq-cart-summary-card"', false);
        $response->assertSee('sq-cart-checkout-btn', false);
        $response->assertSee('sq-cart-continue-btn', false);

        // Product links point to shop details & no stray product_id printed beside name
        $response->assertSee('const shopProductBaseUrl = "'.route('web.shop').'"', false);
        $response->assertSee(':href="productUrl(item.product_id)"', false);
        $response->assertSee(':aria-label="item.name + \' - \' + qtyLabel"', false);
        $response->assertDontSee('@{{item.name}}  @{{item.product_id}}', false);

        // Discounted and regular pricing + server-authoritative totals
        $response->assertSee('sq-cart-offer-tag', false);
        $response->assertSee('sq-cart-price-original', false);
        $response->assertSee('serverSubtotal', false);
        $response->assertSee('serverTotal', false);
        $response->assertSee('initialServerSubtotal = 11', false);
        $response->assertSee('initialServerTotal = 10.8', false);
        $response->assertSee('discountSavings', false);

        // Circular header cart badge preserved
        $response->assertSee('id="header-cart-count"', false);
        $response->assertSee('data-cart-count="3"', false);
        $response->assertSee('window.updateHeaderCartCount', false);

        // Shared Get-a-Quote banner preserved with Contact Us link
        $response->assertSee('id="get-quote-section"', false);
        $response->assertSee(__('web.get_quote'), false);
        $response->assertSee(route('web.contact'), false);
    }

    #[DataProvider('locales')]
    public function test_empty_cart_renders_refined_card_with_icon_and_shop_cta(string $locale): void
    {
        $user = $this->prepareDatabase($locale, emptyCart: true);

        $response = $this->actingAs($user)->get('/'.$locale.'/cart');
        $response->assertOk();

        $response->assertSee('class="sq-cart-empty-card"', false);
        $response->assertSee('class="sq-cart-empty-icon"', false);
        $response->assertSee(__('web.cart_empty'), false);
        $response->assertSee(__('web.start_shopping'), false);
        $response->assertSee('href="'.route('web.shop').'"', false);
        $response->assertDontSee('class="sq-cart-items-card"', false);
        $response->assertDontSee('class="sq-cart-summary-card"', false);
    }

    #[DataProvider('locales')]
    public function test_related_products_heading_renders_for_products_with_and_without_3d_model(string $locale): void
    {
        $user = $this->prepareDatabase($locale);
        $expectedHeading = $locale === 'ar' ? 'منتجات ذات صلة' : 'Related Products';

        // Product #2 WITH 3D model and related products in category 1
        $withModel = $this->actingAs($user)->get('/'.$locale.'/shop/2');
        $withModel->assertOk();
        $withModel->assertSee('<h2 class="sq-pd-section-heading sq-pd-related-heading">'.$expectedHeading.'</h2>', false);
        $withModel->assertSee('<model-viewer', false);

        // Product #3 WITHOUT 3D model and related products in category 1
        $withoutModel = $this->actingAs($user)->get('/'.$locale.'/shop/3');
        $withoutModel->assertOk();
        $withoutModel->assertSee('<h2 class="sq-pd-section-heading sq-pd-related-heading">'.$expectedHeading.'</h2>', false);
        $withoutModel->assertDontSee('<model-viewer', false);

        // Product #5 is the sole item in category 2 -> NO related products, heading MUST NOT render
        $noRelated = $this->actingAs($user)->get('/'.$locale.'/shop/5');
        $noRelated->assertOk();
        $noRelated->assertDontSee('sq-pd-related-heading', false);
        $noRelated->assertDontSee($expectedHeading, false);
    }

    public function test_shared_contact_us_cta_css_rules_exist_with_strong_contrast_and_states(): void
    {
        $css = (string) file_get_contents(base_path('public/web_assets/css/phase02-header-footer.css'));

        $this->assertStringContainsString('.get-quote-section .get-quote a.btn-link', $css);
        $this->assertStringContainsString('background-color: #0e1319;', $css);
        $this->assertStringContainsString('color: #ffffff !important;', $css);
        $this->assertStringContainsString(':hover', $css);
        $this->assertStringContainsString(':focus-visible', $css);
        $this->assertStringContainsString(':active', $css);
        $this->assertStringContainsString('flex-direction: column;', $css);
        $this->assertStringContainsString('padding: 10px 24px !important;', $css);
    }

    public function test_phase06_cart_css_includes_responsive_card_layout_and_scoped_stepper(): void
    {
        $css = (string) file_get_contents(base_path('public/web_assets/css/phase06-shopping-cart.css'));

        $this->assertStringContainsString('.sq-cart-grid', $css);
        $this->assertStringContainsString('grid-template-areas:', $css);
        $this->assertStringContainsString('.sq-cart-page .product-quantity .sq-qty-stepper', $css);
        $this->assertStringContainsString('position: static !important;', $css);
        $this->assertStringContainsString('.sq-cart-page .sq-cart-checkout-btn', $css);
        $this->assertStringContainsString('.sq-cart-page .sq-cart-empty-card', $css);
        $this->assertStringContainsString('overflow-x: clip;', $css);
    }

    private function prepareDatabase(string $locale, bool $emptyCart = false): User
    {
        $this->locale = $locale;
        $this->refreshApplication();
        $this->app->instance('request', Request::create('http://localhost/'.$locale));
        $this->app['config']->set(['database.default' => 'sqlite']);
        DB::purge('sqlite');

        DB::statement('CREATE TABLE users (id INTEGER PRIMARY KEY, name TEXT, email TEXT, password TEXT)');
        DB::statement('CREATE TABLE shop_categories (id INTEGER PRIMARY KEY, name_en TEXT, name_ar TEXT)');
        DB::statement('CREATE TABLE shop_products (id INTEGER PRIMARY KEY, category_id INTEGER, name_en TEXT, name_ar TEXT, description_en TEXT, description_ar TEXT, image TEXT, price REAL, discount REAL, box_models TEXT)');
        DB::statement('CREATE TABLE shop_product_images (id INTEGER PRIMARY KEY AUTOINCREMENT, product_id INTEGER, image TEXT)');
        DB::statement('CREATE TABLE shop_carts (id INTEGER PRIMARY KEY AUTOINCREMENT, user_id INTEGER, product_id INTEGER, qty INTEGER, created_at TEXT NULL, updated_at TEXT NULL)');
        DB::statement('CREATE TABLE sliders (id INTEGER PRIMARY KEY AUTOINCREMENT, image TEXT, page TEXT)');
        DB::statement('CREATE TABLE site_data (id INTEGER PRIMARY KEY AUTOINCREMENT, key TEXT, value TEXT)');
        DB::statement('CREATE TABLE product_categories (id INTEGER PRIMARY KEY AUTOINCREMENT, name_en TEXT, name_ar TEXT, slug TEXT)');

        DB::table('users')->insert([
            'id' => 42,
            'name' => 'Buyer User',
            'email' => 'buyer@example.test',
            'password' => 'not-a-real-hash',
        ]);

        DB::table('shop_categories')->insert([
            ['id' => 1, 'name_en' => 'Thermal Boxes', 'name_ar' => 'صناديق حرارية'],
            ['id' => 2, 'name_en' => 'Solo Category', 'name_ar' => 'فئة منفردة'],
        ]);

        DB::table('shop_products')->insert([
            [
                'id' => 1,
                'category_id' => 1,
                'name_en' => 'Fish Box XL',
                'name_ar' => 'صندوق أسماك XL',
                'description_en' => '<p>Regular insulated box.</p>',
                'description_ar' => '<p>صندوق معزول عادي.</p>',
                'image' => 'one.jpg',
                'price' => 4.5,
                'discount' => 0,
                'box_models' => 'fish_xl.glb',
            ],
            [
                'id' => 2,
                'category_id' => 1,
                'name_en' => 'Fish Box L',
                'name_ar' => 'صندوق أسماك L',
                'description_en' => '<p>Discounted insulated box.</p>',
                'description_ar' => '<p>صندوق معزول بخصم.</p>',
                'image' => 'two.jpg',
                'price' => 2.0,
                'discount' => 10,
                'box_models' => 'fish_l.glb',
            ],
            [
                'id' => 3,
                'category_id' => 1,
                'name_en' => 'Fish Box M',
                'name_ar' => 'صندوق أسماك M',
                'description_en' => '<p>No 3D model item.</p>',
                'description_ar' => '<p>منتج بدون نموذج ثلاثي الأبعاد.</p>',
                'image' => 'three.jpg',
                'price' => 6.25,
                'discount' => 0,
                'box_models' => null,
            ],
            [
                'id' => 5,
                'category_id' => 2,
                'name_en' => 'Solo Product',
                'name_ar' => 'منتج منفرد',
                'description_en' => '<p>No siblings in category 2.</p>',
                'description_ar' => '<p>لا توجد منتجات أخرى في الفئة 2.</p>',
                'image' => 'five.jpg',
                'price' => 8.0,
                'discount' => 0,
                'box_models' => null,
            ],
        ]);

        if (! $emptyCart) {
            DB::table('shop_carts')->insert([
                ['user_id' => 42, 'product_id' => 1, 'qty' => 2],
                ['user_id' => 42, 'product_id' => 2, 'qty' => 1],
            ]);
        }

        View::share('data', [
            'logo_image' => 'logo.png',
            'hotline' => '+9651878976',
            'hotline2' => '+9651878976',
            'email' => 'info@styroq.com',
            'email2' => 'info@styroq.com',
            'facebook' => 'https://example.test/fb',
            'instagram' => 'https://example.test/ig',
            'youtube' => 'https://example.test/yt',
            'linkedin' => 'https://example.test/li',
            'address' => 'Address 1',
            'address2' => 'Address 2',
            'copyright' => 'Copyright © 2026 AL-Qatami Insulation Factory. All rights reserved.',
            'whatsapp' => '9651878976',
            'shop_title' => 'Shop',
            'logos' => [],
        ]);
        View::share('categories', collect([]));

        return User::findOrFail(42);
    }
}
