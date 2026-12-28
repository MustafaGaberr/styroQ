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
class Phase04ShopUiRefinementTest extends TestCase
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

    public function test_scoped_phase04_stylesheet_exists_and_is_mirrored_identically(): void
    {
        $rootCss = base_path('web_assets/css/phase04-shop.css');
        $publicCss = base_path('public/web_assets/css/phase04-shop.css');

        $this->assertFileExists($rootCss);
        $this->assertFileExists($publicCss);
        $this->assertSame(file_get_contents($rootCss), file_get_contents($publicCss));
        $css = (string) file_get_contents($publicCss);
        $this->assertStringContainsString('.sq-shop-page', $css);
        $this->assertMatchesRegularExpression('~\.product-img\.sq-product-media\s*\{[^}]*aspect-ratio:\s*1\s*/\s*1\s*;~', $css);
        $this->assertMatchesRegularExpression('~\.sq-product-media-link\s*\{[^}]*padding:\s*0\s*;~', $css);
        $this->assertMatchesRegularExpression('~\.sq-product-media img\s*\{[^}]*object-fit:\s*cover\s*;~', $css);
        $this->assertStringContainsString('phase04-shop.css?v=04', (string) file_get_contents(resource_path('views/web/shop/products.blade.php')));
    }

    #[DataProvider('locales')]
    public function test_shop_listing_renders_refined_cards_filters_prices_and_phase01_02_chrome(string $locale): void
    {
        $user = $this->prepareShopDatabase($locale, 28);
        $dir = $locale === 'ar' ? 'rtl' : 'ltr';

        $response = $this->actingAs($user)->get('/'.$locale.'/shop');
        $response->assertOk();

        // Scoped Phase 04 stylesheet & containers
        $response->assertSee('web_assets/css/phase04-shop.css?v=04', false);
        $response->assertSee('class="content-wrapper pad-none shop-page sq-shop-page"', false);
        $response->assertSee('class="container shop" dir="'.$dir.'"', false);
        $response->assertSee('sq-shop-filter-box', false);

        // Accessible label-input associations & existing filter controls
        $response->assertSee('for="srtSelect"', false);
        $response->assertSee('id="srtSelect" name="s"', false);
        $response->assertSee('id="catSelect" name="cat"', false);
        $response->assertSee('value="'.__('web.filter').'"', false);
        $response->assertSee('value="'.__('web.clear').'"', false);

        // Refined equal-height card structure, badges, prices & local Add to Cart SVG
        $response->assertSee('sq-product-card', false);
        $response->assertSee('sq-product-media', false);
        $response->assertSee('sq-offer-badge', false);
        $response->assertSee(__('web.offer'), false);
        $response->assertSee('sq-product-title', false);
        $response->assertSee('sq-product-price', false);
        $response->assertSee('sq-price-original', false);
        $response->assertSee('sq-price-current', false);
        $response->assertSee(__('web.currency'), false);
        $response->assertSee('styroq-add-to-cart-btn', false);
        $response->assertSee('class="styroq-cart-svg"', false);
        $response->assertSee('onclick="addToCart(1)"', false);

        // Long EN/AR title rendered safely inside title element
        $expectedLongTitle = $locale === 'ar'
            ? 'صندوق نقل المأكولات البحرية المعزول حرارياً شديد التحمل مع غطاء متشابك مقوى مقاس XL'
            : 'Heavy Duty Insulated Seafood Transport Box With Reinforced Interlocking Lid System XL';
        $response->assertSee($expectedLongTitle);

        // Discounted & regular prices preserved
        $response->assertSee('12.5', false);
        $response->assertSee('10', false);

        // Pagination renders page 2 link, aria-current="page", and accessible nav
        $response->assertSee('<nav aria-label="Pagination">', false);
        $response->assertSee('aria-current="page"', false);
        $response->assertSee('aria-disabled="true" tabindex="-1"', false);
        $response->assertSee('page=2', false);

        // Phase 01/02 header, circular cart badge & footer intact
        $response->assertSee('web_assets/css/phase02-header-footer.css?v=06', false);
        $response->assertSee('id="header-cart-count" data-cart-count="3" data-cart-digits="1"', false);
        $response->assertSee('window.updateHeaderCartCount', false);
    }

    #[DataProvider('locales')]
    public function test_shop_search_category_filter_pagination_and_empty_state(string $locale): void
    {
        $user = $this->prepareShopDatabase($locale, 28);

        // Category filter + search preserved across query params
        $filtered = $this->actingAs($user)->get('/'.$locale.'/shop?cat=1');
        $filtered->assertOk();
        $filtered->assertSee('value="1" selected', false);
        $filtered->assertSee('sq-product-card', false);

        // Page 2 displays remaining items (25-28 of 28)
        $page2 = $this->actingAs($user)->get('/'.$locale.'/shop?page=2');
        $page2->assertOk();
        $page2->assertSee('page=1', false);
        $page2->assertSee(__('web.showing_results', ['from' => 25, 'to' => 28, 'total' => 28]), false);

        // Empty results state reuses existing translations only
        $empty = $this->actingAs($user)->get('/'.$locale.'/shop?s=definitely-no-matching-product-xyz');
        $empty->assertOk();
        $empty->assertSee('sq-shop-empty', false);
        $empty->assertSee(__('web.showing_results', ['from' => 0, 'to' => 0, 'total' => 0]), false);
        $empty->assertSee('value="'.__('web.clear').'"', false);
        $empty->assertDontSee('sq-product-card', false);
    }

    public function test_add_to_cart_endpoint_still_increments_cart_count(): void
    {
        $user = $this->prepareShopDatabase('en', 4);

        $response = $this->actingAs($user)
            ->postJson(route('web.cart.store'), ['product_id' => 1]);

        $response->assertOk();
        $response->assertJson([
            'status' => true,
            'cart_count' => 4,
        ]);
    }

    private function prepareShopDatabase(string $locale, int $productCount): User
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
            ['id' => 2, 'name_en' => 'Insulation Boards', 'name_ar' => 'ألواح العزل'],
        ]);

        $rows = [];
        for ($i = 1; $i <= $productCount; $i++) {
            $isLong = $i === 1;
            $isDiscounted = $i % 3 === 1;
            $rows[] = [
                'id' => $i,
                'category_id' => $i <= 20 ? 1 : 2,
                'name_en' => $isLong
                    ? 'Heavy Duty Insulated Seafood Transport Box With Reinforced Interlocking Lid System XL'
                    : 'Shop Item '.$i,
                'name_ar' => $isLong
                    ? 'صندوق نقل المأكولات البحرية المعزول حرارياً شديد التحمل مع غطاء متشابك مقوى مقاس XL'
                    : 'منتج متجر '.$i,
                'description_en' => '<p>Desc '.$i.'</p>',
                'description_ar' => '<p>وصف '.$i.'</p>',
                'image' => 'item-'.$i.'.jpg',
                'price' => $i === 1 ? 12.5 : (5.0 + $i),
                'discount' => $isDiscounted ? 20 : 0,
                'box_models' => null,
            ];
        }
        DB::table('shop_products')->insert($rows);

        DB::table('shop_carts')->insert([
            ['user_id' => 42, 'product_id' => 1, 'qty' => 2],
            ['user_id' => 42, 'product_id' => 2, 'qty' => 1],
        ]);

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
