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
class CartItemRemovalTest extends TestCase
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

    #[DataProvider('locales')]
    public function test_adding_product_updates_cart_count_immediately_and_matches_header(string $locale): void
    {
        $user = $this->prepareCart($locale, emptyCart: true);

        $firstAdd = $this->actingAs($user)->postJson('/'.$locale.'/cart', ['product_id' => 1]);
        $firstAdd->assertOk()
            ->assertJson(['status' => true, 'cart_count' => 1]);

        $secondAddSame = $this->actingAs($user)->postJson('/'.$locale.'/cart', ['product_id' => 1]);
        $secondAddSame->assertOk()
            ->assertJson(['status' => true, 'cart_count' => 2]);

        $thirdAddOther = $this->actingAs($user)->postJson('/'.$locale.'/cart', ['product_id' => 2]);
        $thirdAddOther->assertOk()
            ->assertJson(['status' => true, 'cart_count' => 3]);

        $cartView = $this->actingAs($user)->get('/'.$locale.'/cart');
        $cartView->assertOk();
        $cartView->assertSee('data-cart-count="3"', false);
        $cartView->assertSee('window.updateHeaderCartCount', false);

        $productView = $this->actingAs($user)->get('/'.$locale.'/shop/1');
        $productView->assertOk();
        $productView->assertSee('updateHeaderCartCount(data.cart_count)', false);
        $productView->assertSee('data-cart-count="3"', false);

        $shopView = $this->actingAs($user)->get('/'.$locale.'/shop');
        $shopView->assertOk();
        $shopView->assertSee('updateHeaderCartCount(data.cart_count)', false);
        $shopView->assertSee('data-cart-count="3"', false);
    }

    #[DataProvider('locales')]
    public function test_quantity_update_persists_recalculates_totals_and_matches_checkout(string $locale): void
    {
        $user = $this->prepareCart($locale);

        // Product 1: price 4.500, discount 0 -> qty 3 => 13.500
        // Product 2: price 2.000, discount 10% (final 1.800) -> qty 2 => subtotal 4.000, total 3.600
        $response = $this->actingAs($user)->postJson('/'.$locale.'/cart_update', [
            'products' => [
                ['product_id' => 1, 'qty' => 3],
                ['product_id' => 2, 'qty' => 2],
            ],
        ]);

        $response->assertOk()
            ->assertJson([
                'status' => true,
                'cart_count' => 5,
                'subtotal' => 17.5,
                'total' => 17.1,
            ])
            ->assertJsonCount(2, 'products');

        $this->assertDatabaseHas('shop_carts', ['user_id' => $user->id, 'product_id' => 1, 'qty' => 3]);
        $this->assertDatabaseHas('shop_carts', ['user_id' => $user->id, 'product_id' => 2, 'qty' => 2]);

        $cartView = $this->actingAs($user)->get('/'.$locale.'/cart');
        $cartView->assertOk();
        $cartView->assertSee('data-cart-count="5"', false);
        $cartView->assertSee('"qty":3', false);
        $cartView->assertSee('"qty":2', false);

        $checkoutView = $this->actingAs($user)->get('/'.$locale.'/checkout');
        $checkoutView->assertOk();
        $checkoutView->assertSee('data-cart-count="5"', false);
        $checkoutView->assertSee('"qty":3', false);
        $checkoutView->assertSee('"qty":2', false);
    }

    #[DataProvider('locales')]
    public function test_deleting_single_cart_item_persists_across_cart_and_checkout(string $locale): void
    {
        $user = $this->prepareCart($locale);
        $firstCartId = (int) DB::table('shop_carts')->where('user_id', $user->id)->where('product_id', 1)->value('id');

        $response = $this->actingAs($user)
            ->post('/'.$locale.'/cart/'.$firstCartId, ['_method' => 'DELETE'], ['Accept' => 'application/json']);

        $response->assertOk()
            ->assertJson([
                'status' => true,
                'cart_count' => 1,
                'subtotal' => 2.0,
                'total' => 1.8,
            ])
            ->assertJsonCount(1, 'products')
            ->assertJsonPath('products.0.product_id', 2);

        $this->assertDatabaseMissing('shop_carts', ['id' => $firstCartId]);
        $this->assertDatabaseHas('shop_carts', ['user_id' => $user->id, 'product_id' => 2]);

        $expectedKeep = $locale === 'ar' ? 'المنتج الثاني' : 'Product Two';
        $expectedGone = $locale === 'ar' ? 'المنتج الأول' : 'Product One';
        $expectedKeepJson = trim(json_encode($expectedKeep), '"');
        $expectedGoneJson = trim(json_encode($expectedGone), '"');

        $cartView = $this->actingAs($user)->get('/'.$locale.'/cart');
        $cartView->assertOk();
        $cartView->assertSee('data-cart-count="1"', false);
        $cartView->assertSee($expectedKeepJson, false);
        $cartView->assertDontSee($expectedGoneJson, false);

        $checkoutView = $this->actingAs($user)->get('/'.$locale.'/checkout');
        $checkoutView->assertOk();
        $checkoutView->assertSee('data-cart-count="1"', false);
        $checkoutView->assertSee($expectedKeepJson, false);
        $checkoutView->assertDontSee($expectedGoneJson, false);
    }

    public function test_deleting_last_cart_item_empties_cart_and_redirects_checkout(): void
    {
        $user = $this->prepareCart('en', singleItem: true);
        $onlyCartId = (int) DB::table('shop_carts')->where('user_id', $user->id)->value('id');

        $response = $this->actingAs($user)
            ->post('/en/cart/'.$onlyCartId, ['_method' => 'DELETE'], ['Accept' => 'application/json']);

        $response->assertOk()
            ->assertJson([
                'status' => true,
                'products' => [],
                'cart_count' => 0,
                'subtotal' => 0,
                'total' => 0,
            ]);

        $this->assertDatabaseCount('shop_carts', 0);

        $checkoutResponse = $this->actingAs($user)->get('/en/checkout');
        $checkoutResponse->assertRedirect(url('/en/cart'));
    }

    #[DataProvider('locales')]
    public function test_empty_cart_update_clears_database_and_returns_zero_totals(string $locale): void
    {
        $user = $this->prepareCart($locale);

        $response = $this->actingAs($user)
            ->postJson('/'.$locale.'/cart_update', ['products' => []]);

        $response->assertOk()
            ->assertJson([
                'status' => true,
                'products' => [],
                'cart_count' => 0,
                'subtotal' => 0,
                'total' => 0,
            ]);

        $this->assertDatabaseCount('shop_carts', 0);
    }

    public function test_cart_update_returns_fresh_row_ids_for_subsequent_delete(): void
    {
        $user = $this->prepareCart('en');

        $updateResponse = $this->actingAs($user)
            ->postJson('/en/cart_update', [
                'products' => [
                    ['product_id' => 1, 'qty' => 3],
                    ['product_id' => 2, 'qty' => 4],
                ],
            ]);

        $updateResponse->assertOk()
            ->assertJson(['status' => true, 'cart_count' => 7])
            ->assertJsonCount(2, 'products');

        $returnedProducts = $updateResponse->json('products');
        $firstFreshId = $returnedProducts[0]['id'];
        $this->assertNotNull($firstFreshId);
        $this->assertSame(3, (int) $returnedProducts[0]['qty']);

        $deleteResponse = $this->actingAs($user)
            ->post('/en/cart/'.$firstFreshId, ['_method' => 'DELETE'], ['Accept' => 'application/json']);

        $deleteResponse->assertOk()
            ->assertJson(['status' => true, 'cart_count' => 4])
            ->assertJsonCount(1, 'products')
            ->assertJsonPath('products.0.product_id', 2)
            ->assertJsonPath('products.0.qty', 4);
    }

    public function test_cart_ownership_is_enforced_for_delete_and_update(): void
    {
        $userA = $this->prepareCart('en', singleItem: true);
        DB::table('users')->insert([
            'id' => 99,
            'name' => 'Other User',
            'email' => 'other@example.test',
            'password' => 'not-a-real-hash',
        ]);
        $userBCartId = (int) DB::table('shop_carts')->insertGetId([
            'user_id' => 99,
            'product_id' => 2,
            'qty' => 5,
        ]);

        $deleteResponse = $this->actingAs($userA)
            ->post('/en/cart/'.$userBCartId, ['_method' => 'DELETE'], ['Accept' => 'application/json']);

        $deleteResponse->assertNotFound();
        $this->assertDatabaseHas('shop_carts', ['id' => $userBCartId, 'user_id' => 99, 'qty' => 5]);

        $updateResponse = $this->actingAs($userA)
            ->postJson('/en/cart_update', ['products' => []]);

        $updateResponse->assertOk()->assertJson(['cart_count' => 0]);
        $this->assertDatabaseHas('shop_carts', ['id' => $userBCartId, 'user_id' => 99, 'qty' => 5]);
        $this->assertSame(0, DB::table('shop_carts')->where('user_id', $userA->id)->count());
    }

    public function test_cart_update_rejects_missing_products_or_zero_qty(): void
    {
        $user = $this->prepareCart('en');

        $missingResponse = $this->actingAs($user)->postJson('/en/cart_update', []);
        $missingResponse->assertStatus(422)->assertJsonValidationErrors(['products']);

        $zeroQtyResponse = $this->actingAs($user)->postJson('/en/cart_update', [
            'products' => [['product_id' => 1, 'qty' => 0]],
        ]);
        $zeroQtyResponse->assertStatus(422)->assertJsonValidationErrors(['products.0.qty']);

        $this->assertDatabaseCount('shop_carts', 2);
    }

    public function test_cart_page_uses_server_backed_handlers(): void
    {
        $user = $this->prepareCart('en');

        $response = $this->actingAs($user)->get('/en/cart');

        $response->assertOk();
        $response->assertSee(':key="item.product_id"', false);
        $response->assertSee('removeItem(item, index)', false);
        $response->assertSee('changeQty(item, 1)', false);
        $response->assertSee('changeQty(item, -1)', false);
        $response->assertSee('onQuantityTyping(item)', false);
        $response->assertSee('confirmedCart', false);
        $response->assertSee('desiredRevision', false);
        $response->assertSee('syncedRevision', false);
        $response->assertSee('pendingRemovals', false);
        $response->assertSee('applyServerSnapshot', false);
        $response->assertSee('flushSync', false);
        $response->assertSee('proceedToCheckout', false);
        $response->assertSee('updateHeaderCartCount', false);
        $response->assertDontSee('name="update_cart"', false);
        $response->assertDontSee('updateCart()', false);
        $response->assertDontSee('@click="cart.splice(index, 1)"', false);
    }

    public static function locales(): array
    {
        return [['en'], ['ar']];
    }

    private function prepareCart(string $locale, bool $singleItem = false, bool $emptyCart = false): User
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
        DB::statement('CREATE TABLE shop_countries (id INTEGER PRIMARY KEY, name_en TEXT, name_ar TEXT)');
        DB::statement('CREATE TABLE shop_shipping_methods (id INTEGER PRIMARY KEY, name_en TEXT, name_ar TEXT, cost REAL)');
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
        DB::table('shop_countries')->insert([
            'id' => 1,
            'name_en' => 'Kuwait',
            'name_ar' => 'الكويت',
        ]);
        DB::table('shop_shipping_methods')->insert([
            'id' => 1,
            'name_en' => 'Standard',
            'name_ar' => 'عادي',
            'cost' => 1.5,
        ]);

        if (! $emptyCart) {
            DB::table('shop_carts')->insert(['user_id' => 42, 'product_id' => 1, 'qty' => 2]);
            if (! $singleItem) {
                DB::table('shop_carts')->insert(['user_id' => 42, 'product_id' => 2, 'qty' => 1]);
            }
        }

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
