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
class Phase05ProductDetailsRefinementTest extends TestCase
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

    public function test_phase05_assets_exist_and_are_mirrored_identically(): void
    {
        $pairs = [
            'web_assets/css/phase05-product-details.css',
            'web_assets/css/phase04-shop.css',
            'web_assets/css/phase02-header-footer.css',
            'web_assets/js/custom.js',
        ];

        foreach ($pairs as $rel) {
            $rootPath = base_path($rel);
            $publicPath = base_path('public/'.$rel);

            $this->assertFileExists($rootPath, $rel);
            $this->assertFileExists($publicPath, 'public/'.$rel);
            $this->assertSame(file_get_contents($rootPath), file_get_contents($publicPath), 'Mirror mismatch for '.$rel);
        }

        $appView = (string) file_get_contents(resource_path('views/web/layouts/app.blade.php'));
        $this->assertStringContainsString('phase02-header-footer.css?v=06', $appView);
        $this->assertStringContainsString('custom.js?v=06', $appView);

        $productView = (string) file_get_contents(resource_path('views/web/shop/product.blade.php'));
        $this->assertStringContainsString('phase05-product-details.css?v=12', $productView);

        $shopView = (string) file_get_contents(resource_path('views/web/shop/products.blade.php'));
        $this->assertStringContainsString('phase04-shop.css?v=04', $shopView);
    }

    public function test_rtl_mobile_drawer_css_and_js_mirror_direction_correctly(): void
    {
        $css = (string) file_get_contents(base_path('public/web_assets/css/phase02-header-footer.css'));
        $this->assertStringContainsString('.zmm-wrapper[dir="ltr"]', $css);
        $this->assertStringContainsString('.zmm-wrapper[dir="rtl"]', $css);
        $this->assertStringContainsString('right: -100%;', $css);
        $this->assertStringContainsString('left: -100%;', $css);
        $this->assertStringContainsString('.zmm-backdrop', $css);
        $this->assertStringContainsString('body.zmm-open .zmm-backdrop', $css);

        $js = (string) file_get_contents(base_path('public/web_assets/js/custom.js'));
        $this->assertStringContainsString('isZmmRtl', $js);
        $this->assertStringContainsString("animate( { right: \"0\" }", $js);
        $this->assertStringContainsString("animate( { right: \"-100%\" }", $js);
        $this->assertStringContainsString("animate( { left: \"0\" }", $js);
        $this->assertStringContainsString("animate( { left: \"-100%\" }", $js);
        $this->assertStringContainsString('zmm-backdrop', $js);
        $this->assertStringContainsString('Escape', $js);
    }

    public function test_offer_hanging_ribbon_css_and_custom_dropdown_rules(): void
    {
        $css = (string) file_get_contents(base_path('public/web_assets/css/phase04-shop.css'));
        $this->assertStringContainsString('clip-path: polygon(0 0, 100% 0, 100% 100%, 50% calc(100% - 8px), 0 100%);', $css);
        $this->assertStringContainsString('border-radius: 0 !important;', $css);
        $this->assertStringContainsString('top: 0;', $css);
        $this->assertStringContainsString('.sq-shop-grid[dir="ltr"] .offer.sq-offer-badge', $css);
        $this->assertStringContainsString('.sq-shop-grid[dir="rtl"] .offer.sq-offer-badge', $css);
        $this->assertStringContainsString('.sq-select-wrap', $css);
        $this->assertStringContainsString('.sq-select-trigger', $css);
        $this->assertStringContainsString('.sq-select-menu', $css);
        $this->assertStringContainsString('.sq-select-option[aria-selected="true"]', $css);
    }

    #[DataProvider('locales')]
    public function test_discounted_product_with_3d_model_and_gallery_renders_refined_view(string $locale): void
    {
        $user = $this->prepareDatabase($locale);
        $dir = $locale === 'ar' ? 'rtl' : 'ltr';

        $response = $this->actingAs($user)->get('/'.$locale.'/shop/2');
        $response->assertOk();

        // Scoped Phase 05 layout & direction
        $response->assertSee('web_assets/css/phase05-product-details.css?v=12', false);
        $response->assertSee('class="page-title-wrap typo-white sq-product-header" dir="'.$dir.'"', false);
        $response->assertSee('class="content-wrapper pad-none sq-product-page" dir="'.$dir.'"', false);

        // Breadcrumb includes Home, Shop & Product Name
        $response->assertSee('<nav id="breadcrumb" class="breadcrumb mb-2" aria-label="Breadcrumb">', false);
        $response->assertSee(__('web.home'), false);
        $response->assertSee(__('web.shop'), false);
        $response->assertSee('aria-current="page"', false);

        // Category chip, title, discounted + regular KWD pricing
        $response->assertSee('sq-pd-category-chip', false);
        $response->assertSee('sq-pd-price-current', false);
        $response->assertSee('sq-pd-price-original', false);
        $response->assertSee(__('web.currency'), false);
        $response->assertSee('10', false);
        $response->assertSee('8.000', false);

        // Add to Cart consistency with Phase 04 & StorefrontHtml description
        $response->assertSee('styroq-add-to-cart-btn', false);
        $response->assertSee('class="styroq-cart-svg"', false);
        $response->assertSee('onclick="addToCart(2)"', false);
        $response->assertSee(__('web.description'), false);
        $response->assertDontSee('<script>alert(1)</script>', false);

        // 3D model viewer, scroll-safe guard & controls preserved with dynamic GLB path
        $response->assertSee('<model-viewer', false);
        $response->assertSee('id="myModel"', false);
        $response->assertSee('disable-zoom', false);
        $response->assertSee('id="sqPdViewerGuard"', false);
        $response->assertSee('/public/models/fish_l.glb', false);
        $response->assertSee('id="loader-container"', false);
        $response->assertSee('id="progress-fill"', false);
        $response->assertSee('id="sqPdViewerReset"', false);
        $response->assertSee('id="sqPdViewerZoomIn"', false);
        $response->assertSee('id="sqPdViewerZoomOut"', false);
        $response->assertSee('id="sqPdViewerRotate"', false);
        $response->assertSee('sq-pd-viewer-error', false);

        // Gallery thumbnails present (main image + 2 extra images = 3 buttons)
        $response->assertSee('class="sq-pd-thumbs"', false);
        $response->assertSee('images/shop_products/prod2-a.jpg', false);
        $response->assertSee('images/shop_products/prod2-b.jpg', false);

        // Related products use semantic alt text, full-card click & Add to Cart button (no Show button)
        $response->assertSee('sq-pd-related-card', false);
        $response->assertSee('sq-pd-related-add-btn', false);
        $response->assertSee('onclick="event.stopPropagation(); addToCart(', false);
        $response->assertDontSee('sq-pd-show-btn', false);
        $response->assertDontSee('alt="blog-img"', false);

        // Structured JSON-LD preserved
        $response->assertSee('application/ld+json', false);
        $response->assertSee('https://schema.org', false);
    }

    public function test_phase05_css_enforces_full_width_add_to_cart_stretched_card_and_viewer_guard(): void
    {
        $css = (string) file_get_contents(base_path('public/web_assets/css/phase05-product-details.css'));
        $this->assertStringContainsString('.sq-pd-related-title-link::after', $css);
        $this->assertStringContainsString('inset: 0;', $css);
        $this->assertStringContainsString('.sq-pd-viewer-guard', $css);
        $this->assertStringContainsString('.sq-pd-viewer-stage.is-interactive .sq-pd-viewer-guard', $css);
        $this->assertStringContainsString('width: 100%;', $css);
        $this->assertStringContainsString('.sq-pd-related-add-btn', $css);
    }

    public function test_product_main_and_related_images_fill_square_media_without_padding(): void
    {
        $css = (string) file_get_contents(base_path('public/web_assets/css/phase05-product-details.css'));
        $this->assertMatchesRegularExpression('/\.sq-pd-main-stage\s*\{[^}]*aspect-ratio:\s*1\s*\/\s*1;[^}]*overflow:\s*hidden;/s', $css);
        $this->assertMatchesRegularExpression('/\.sq-pd-main-link\s*\{[^}]*padding:\s*0;/s', $css);
        $this->assertMatchesRegularExpression('/\.sq-pd-main-img\s*\{[^}]*width:\s*100%;[^}]*height:\s*100%;[^}]*object-fit:\s*cover;/s', $css);
        $this->assertMatchesRegularExpression('/\.sq-pd-related-media\s*\{[^}]*aspect-ratio:\s*1\s*\/\s*1;[^}]*padding:\s*0;/s', $css);
        $this->assertMatchesRegularExpression('/\.sq-pd-related-media img\s*\{[^}]*width:\s*100%;[^}]*height:\s*100%;[^}]*object-fit:\s*cover;/s', $css);
        $this->assertDoesNotMatchRegularExpression('/\.sq-pd-main-link\s*\{[^}]*padding:\s*[1-9]/s', $css);

        $view = (string) file_get_contents(resource_path('views/web/shop/product.blade.php'));
        $this->assertStringContainsString('width="600" height="600"', $view);
        $this->assertStringContainsString('width="320" height="320"', $view);
    }

    public function test_global_layout_eliminates_sticky_icon_overflow_and_uses_modern_fabs(): void
    {
        $appView = (string) file_get_contents(resource_path('views/web/layouts/app.blade.php'));
        $this->assertStringNotContainsString('translate(160px', $appView);
        $this->assertStringContainsString('overflow-x: clip;', $appView);
        $this->assertStringContainsString('.get-quote-section', $appView);
        $this->assertStringContainsString('sticky-icon-label', $appView);
        $this->assertStringContainsString('border-radius: 999px;', $appView);
        $this->assertStringContainsString('sticky-gmail-svg', $appView);
        $this->assertStringContainsString('#25D366', $appView);
        $this->assertStringContainsString('#EA4335', $appView);
    }

    #[DataProvider('locales')]
    public function test_product_without_3d_model_or_extra_gallery_omits_them_cleanly(string $locale): void
    {
        $user = $this->prepareDatabase($locale);

        $response = $this->actingAs($user)->get('/'.$locale.'/shop/3');
        $response->assertOk();

        $response->assertSee('sq-pd-hero-card', false);
        $response->assertDontSee('<model-viewer', false);
        $response->assertDontSee('sq-pd-viewer-card', false);
        $response->assertDontSee('class="sq-pd-thumbs"', false);
        $response->assertDontSee('sq-pd-price-original', false);
    }

    #[DataProvider('locales')]
    public function test_long_product_name_renders_intact_on_details_page(string $locale): void
    {
        $user = $this->prepareDatabase($locale);
        $expectedLongName = $locale === 'ar'
            ? 'صندوق نقل المأكولات البحرية المعزول حرارياً شديد التحمل مع غطاء متشابك مقوى مقاس XL'
            : 'Heavy Duty Insulated Seafood Transport Box With Reinforced Interlocking Lid System XL';

        $response = $this->actingAs($user)->get('/'.$locale.'/shop/4');
        $response->assertOk();
        $response->assertSee($expectedLongName);
        $response->assertSee('/public/models/fish_xl.glb', false);
    }

    #[DataProvider('locales')]
    public function test_shop_page_preserves_dynamic_dropdown_and_shows_ribbon_only_on_discounted_items(string $locale): void
    {
        $user = $this->prepareDatabase($locale);

        $response = $this->actingAs($user)->get('/'.$locale.'/shop?cat=1');
        $response->assertOk();
        $response->assertSee('web_assets/css/phase04-shop.css?v=04', false);
        $response->assertSee('data-sq-custom-select', false);
        $response->assertSee('id="catSelect" name="cat"', false);
        $response->assertSee('value="1" selected', false);
        $response->assertSee('sq-select-trigger', false);

        // Category 1 has 4 products: only product #2 (discount=20) and #4 (discount=15) should show Offer ribbon
        $this->assertSame(2, substr_count($response->getContent(), 'class="offer bg-danger sq-offer-badge"'));
    }

    public function test_add_to_cart_from_product_details_increments_cart_count(): void
    {
        $user = $this->prepareDatabase('en');

        $response = $this->actingAs($user)
            ->postJson(route('web.cart.store'), ['product_id' => 2]);

        $response->assertOk();
        $response->assertJson([
            'status' => true,
            'cart_count' => 4,
        ]);
    }

    private function prepareDatabase(string $locale): User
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

        DB::table('shop_products')->insert([
            [
                'id' => 1,
                'category_id' => 1,
                'name_en' => 'Fish Box XL',
                'name_ar' => 'صندوق أسماك XL',
                'description_en' => '<p>Regular insulated box.</p>',
                'description_ar' => '<p>صندوق معزول عادي.</p>',
                'image' => 'prod1.jpg',
                'price' => 4.5,
                'discount' => 0,
                'box_models' => 'fish_xl.glb',
            ],
            [
                'id' => 2,
                'category_id' => 1,
                'name_en' => 'Fish Box L',
                'name_ar' => 'صندوق أسماك L',
                'description_en' => '<p>Discounted insulated box.</p><script>alert(1)</script>',
                'description_ar' => '<p>صندوق معزول بخصم.</p><script>alert(1)</script>',
                'image' => 'prod2.jpg',
                'price' => 10,
                'discount' => 20,
                'box_models' => 'fish_l.glb',
            ],
            [
                'id' => 3,
                'category_id' => 1,
                'name_en' => 'Fish Box M',
                'name_ar' => 'صندوق أسماك M',
                'description_en' => '<p>No 3D model item.</p>',
                'description_ar' => '<p>منتج بدون نموذج ثلاثي الأبعاد.</p>',
                'image' => 'prod3.jpg',
                'price' => 6.25,
                'discount' => 0,
                'box_models' => null,
            ],
            [
                'id' => 4,
                'category_id' => 1,
                'name_en' => 'Heavy Duty Insulated Seafood Transport Box With Reinforced Interlocking Lid System XL',
                'name_ar' => 'صندوق نقل المأكولات البحرية المعزول حرارياً شديد التحمل مع غطاء متشابك مقوى مقاس XL',
                'description_en' => '<p>Long title product with 3D model.</p>',
                'description_ar' => '<p>منتج بعنوان طويل مع نموذج ثلاثي الأبعاد.</p>',
                'image' => 'prod4.jpg',
                'price' => 14.0,
                'discount' => 15,
                'box_models' => 'fish_xl.glb',
            ],
        ]);

        DB::table('shop_product_images')->insert([
            ['product_id' => 2, 'image' => 'prod2-a.jpg'],
            ['product_id' => 2, 'image' => 'prod2-b.jpg'],
        ]);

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
