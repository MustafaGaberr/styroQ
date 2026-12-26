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
class StorefrontUiFixesTest extends TestCase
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

    public function test_local_google_icon_svg_exists_and_is_mirrored_identically(): void
    {
        $rootSvg = base_path('web_assets/images/icons/google-g.svg');
        $publicSvg = base_path('public/web_assets/images/icons/google-g.svg');

        $this->assertFileExists($rootSvg);
        $this->assertFileExists($publicSvg);

        $rootContents = (string) file_get_contents($rootSvg);
        $publicContents = (string) file_get_contents($publicSvg);

        $this->assertNotSame('', trim($rootContents));
        $this->assertStringContainsString('<svg', $rootContents);
        $this->assertSame($rootContents, $publicContents);
    }

    #[DataProvider('locales')]
    public function test_header_renders_local_svg_cart_icon_and_preserves_counter(string $locale): void
    {
        $user = $this->prepareStorefront($locale);

        $response = $this->actingAs($user)->get('/'.$locale.'/shop');
        $response->assertOk();
        $response->assertSee('class="header-shop-link"', false);
        $response->assertSee('class="header-cart-link"', false);
        $response->assertSee('class="styroq-cart-svg"', false);
        $response->assertSee('id="header-cart-count"', false);
        $response->assertSee('data-cart-count="3"', false);
        $response->assertSee('window.updateHeaderCartCount', false);
        $response->assertDontSee('fa-regular fa-cart-shopping', false);
        $response->assertDontSee('fa fa-shopping-cart', false);
    }

    #[DataProvider('locales')]
    public function test_login_page_uses_local_google_svg_and_preserves_oauth_link(string $locale): void
    {
        $this->prepareStorefront($locale);

        $response = $this->get('/'.$locale.'/login');
        $response->assertOk();
        $response->assertSee('web_assets/images/icons/google-g.svg', false);
        $response->assertSee('auth/google', false);
        $response->assertSee('class="google-btn-icon"', false);
        $response->assertDontSee('upload.wikimedia.org', false);
    }

    #[DataProvider('locales')]
    public function test_shop_listing_and_product_detail_render_local_add_to_cart_svg(string $locale): void
    {
        $user = $this->prepareStorefront($locale);

        $listing = $this->actingAs($user)->get('/'.$locale.'/shop');
        $listing->assertOk();
        $listing->assertSee('styroq-add-to-cart-btn', false);
        $listing->assertSee('class="styroq-cart-svg"', false);
        $listing->assertSee('onclick="addToCart(1)"', false);
        $listing->assertDontSee('fa-regular fa-cart-shopping', false);

        $detail = $this->actingAs($user)->get('/'.$locale.'/shop/1');
        $detail->assertOk();
        $detail->assertSee('styroq-add-to-cart-btn', false);
        $detail->assertSee('class="styroq-cart-svg"', false);
        $detail->assertSee('onclick="addToCart(1)"', false);
        $detail->assertDontSee('fa-regular fa-cart-shopping', false);
    }

    #[DataProvider('locales')]
    public function test_cart_quantity_input_hides_native_spinners_and_keeps_custom_controls(string $locale): void
    {
        $user = $this->prepareStorefront($locale);

        $response = $this->actingAs($user)->get('/'.$locale.'/cart');
        $response->assertOk();
        $response->assertSee('-webkit-inner-spin-button', false);
        $response->assertSee('-webkit-outer-spin-button', false);
        $response->assertSee('-moz-appearance: textfield', false);
        $response->assertSee('cart-qty-input', false);
        $response->assertSee('v-model.number="item.qty"', false);
        $response->assertSee('@change="onQuantityInput(item)"', false);
        $response->assertSee('min="1" step="1" inputmode="numeric"', false);
        $response->assertSee('class="minus"', false);
        $response->assertSee('class="plus"', false);
        $response->assertSee('changeQty(item, -1)', false);
        $response->assertSee('changeQty(item, 1)', false);
    }

    public static function locales(): array
    {
        return [['en'], ['ar']];
    }

    private function prepareStorefront(string $locale): User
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
            'id' => 1,
            'name_en' => 'Boxes',
            'name_ar' => 'صناديق',
        ]);
        DB::table('shop_products')->insert([
            [
                'id' => 1,
                'category_id' => 1,
                'name_en' => 'Product One',
                'name_ar' => 'المنتج الأول',
                'description_en' => '<p>Desc 1</p>',
                'description_ar' => '<p>وصف 1</p>',
                'image' => 'one.jpg',
                'price' => 4.5,
                'discount' => 0,
                'box_models' => null,
            ],
            [
                'id' => 2,
                'category_id' => 1,
                'name_en' => 'Product Two',
                'name_ar' => 'المنتج الثاني',
                'description_en' => '<p>Desc 2</p>',
                'description_ar' => '<p>وصف 2</p>',
                'image' => 'two.jpg',
                'price' => 2.0,
                'discount' => 10,
                'box_models' => null,
            ],
        ]);
        DB::table('shop_carts')->insert([
            ['user_id' => 42, 'product_id' => 1, 'qty' => 2],
            ['user_id' => 42, 'product_id' => 2, 'qty' => 1],
        ]);

        View::share('data', [
            'logo_image' => 'logo.png',
            'hotline' => '12345678',
            'email' => 'info@example.test',
            'facebook' => 'https://example.test/fb',
            'instagram' => 'https://example.test/ig',
            'youtube' => 'https://example.test/yt',
            'linkedin' => 'https://example.test/li',
            'address' => 'Address 1',
            'address2' => 'Address 2',
            'copyright' => 'Copyright',
            'whatsapp' => '12345678',
            'shop_title' => 'Shop',
            'logos' => [],
        ]);
        View::share('categories', collect([]));

        return User::findOrFail(42);
    }
}
