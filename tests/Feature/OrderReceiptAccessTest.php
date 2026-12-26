<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use App\Models\Admin;
use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Bootstrap\LoadConfiguration;
use Illuminate\Foundation\Bootstrap\SetRequestForConsole;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\View;
use Illuminate\Testing\TestResponse;
use Laravel\Socialite\Contracts\Provider;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialUser;
use League\OAuth2\Server\ResourceServer;
use Mockery;
use Monolog\Handler\NullHandler;
use Tests\TestCase;

class OrderReceiptAccessTest extends TestCase
{
    private const EMAIL = 'receipt-owner@example.test';
    private const PASSWORD = 'receipt-test-password';
    private const RECEIPT = '/th/orders/37';
    private const CONTINUATION = 'url.intended_receipt';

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
                'myfatoorah.api_key' => '',
                'myfatoorah.webhook_secret_key' => '',
            ]);
        });
        $app->afterBootstrapping(SetRequestForConsole::class, function ($app) {
            // Localization registers only the prefix for the incoming request.
            $app->instance('request', Request::create('http://localhost/'.$this->locale));
        });
        $app->make(Kernel::class)->bootstrap();

        return $app;
    }

    #[DataProvider('locales')]
    public function test_owner_can_view_the_existing_receipt_without_caching(string $locale): void
    {
        $owner = $this->prepareOrder($locale);
        $this->actingAs($owner, 'web');

        $response = $this->get('/'.$locale.self::RECEIPT);
        $response->assertOk()->assertSee('INV-37')->assertSee(self::EMAIL);
        $this->assertPrivateNoStore($response);
    }

    #[DataProvider('locales')]
    public function test_guest_signs_in_and_returns_to_the_same_receipt(string $locale): void
    {
        $this->prepareOrder($locale);
        $receipt = '/'.$locale.self::RECEIPT;

        $guest = $this->get($receipt);
        $guest->assertRedirect('/'.$locale.'/login')->assertDontSee(self::EMAIL);
        $this->assertPrivateNoStore($guest);

        $this->post('/'.$locale.'/login', $this->credentials())->assertRedirect($receipt);
        $this->get($receipt)->assertOk()->assertSee(self::EMAIL);
    }

    public function test_other_customer_and_nonexistent_orders_return_404(): void
    {
        $this->prepareOrder();
        $otherCustomer = new User(['id' => 8, 'name' => 'Different Customer']);
        $this->actingAs($otherCustomer, 'web');

        foreach ([self::RECEIPT, '/th/orders/999'] as $path) {
            $response = $this->get('/en'.$path);
            $response->assertNotFound()->assertDontSee(self::EMAIL);
            $this->assertPrivateNoStore($response);
        }
    }

    public function test_json_guest_gets_a_private_401_without_saving_a_continuation(): void
    {
        $this->prepareOrder();
        $response = $this->getJson('/en'.self::RECEIPT)->assertUnauthorized()
            ->assertExactJson(['message' => 'Unauthenticated.'])
            ->assertSessionMissing(self::CONTINUATION);
        $this->assertPrivateNoStore($response);
    }

    public function test_head_does_not_replace_a_saved_continuation(): void
    {
        $this->prepareOrder();
        $response = $this->withSession([self::CONTINUATION => '/en/th/orders/38'])
            ->head('/en'.self::RECEIPT)->assertRedirect('/en/login')
            ->assertSessionHas(self::CONTINUATION, '/en/th/orders/38');
        $this->assertPrivateNoStore($response);
    }

    public function test_leading_zero_receipt_id_is_rejected_even_for_the_owner(): void
    {
        $owner = $this->prepareOrder();
        $path = '/en/th/orders/037';
        $guest = $this->get($path)->assertNotFound()->assertSessionMissing(self::CONTINUATION);
        $this->assertPrivateNoStore($guest);

        $this->actingAs($owner, 'web');
        $response = $this->getJson($path)->assertNotFound()
            ->assertExactJson(['message' => 'Not Found']);
        $this->assertPrivateNoStore($response);
    }

    public function test_failed_login_preserves_the_receipt_for_a_successful_retry(): void
    {
        $this->prepareOrder();
        $path = '/en'.self::RECEIPT;
        $this->get($path)->assertRedirect('/en/login');
        $this->post('/en/login', ['email' => self::EMAIL, 'password' => 'wrong-fixture-password'])
            ->assertSessionHas(self::CONTINUATION, $path);
        $this->post('/en/login', $this->credentials())
            ->assertRedirect($path)->assertSessionMissing(self::CONTINUATION);
    }

    #[DataProvider('invalidContinuations')]
    public function test_login_discards_invalid_continuations($value): void
    {
        $this->prepareOrder();
        $this->withSession([self::CONTINUATION => $value])
            ->post('/en/login', $this->credentials())
            ->assertRedirect('/en/shop')->assertSessionMissing(self::CONTINUATION);
    }

    public static function invalidContinuations(): iterable
    {
        yield 'absolute URL' => ['https://example.invalid/en/th/orders/37'];
        yield 'network-path URL' => ['//example.invalid/th/orders/37'];
        yield 'fragment' => ['/en/th/orders/37#fixture'];
        yield 'query' => ['/en/th/orders/37?fixture=discard'];
        yield 'other internal route' => ['/en/shop'];
        yield 'unsupported locale' => ['/xx/th/orders/37'];
        yield 'noncanonical order ID' => ['/ar/th/orders/0037'];
        yield 'outside integer range' => ['/en/th/orders/9999999999999999999999'];
        yield 'invalid type' => [['path' => '/en/th/orders/37']];
    }

    public function test_normal_login_still_redirects_to_the_shop(): void
    {
        $this->prepareOrder();
        $this->get('/en/checkout')->assertRedirect('/en/login');
        $this->post('/en/login', $this->credentials())->assertRedirect('/en/shop');
    }

    #[DataProvider('locales')]
    public function test_google_sign_in_resumes_the_receipt_in_its_original_locale(string $locale): void
    {
        $owner = $this->prepareOrder($locale);
        $owner->update(['google_id' => 'fixture-google-id']);
        $this->get('/'.$locale.self::RECEIPT)->assertRedirect('/'.$locale.'/login');

        $identity = (new SocialUser())->map([
            'id' => 'fixture-google-id',
            'name' => 'Fixture Owner',
            'email' => self::EMAIL,
        ]);
        $provider = Mockery::mock(Provider::class);
        $provider->shouldReceive('user')->once()->andReturn($identity);
        Socialite::shouldReceive('driver')->once()->with('google')->andReturn($provider);

        $this->get('/auth/google/callback')->assertRedirect('/'.$locale.self::RECEIPT);
        $this->get('/'.$locale.self::RECEIPT)->assertOk()->assertSee(self::EMAIL);
    }

    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function test_payment_returns_update_the_order_even_without_a_customer_session(): void
    {
        $this->prepareOrder();
        Mail::fake();
        $gateway = Mockery::mock('overload:MyFatoorah\Library\API\Payment\MyFatoorahPaymentStatus');
        $returns = [
            'paid' => ['Paid', '', 1],
            'failed' => ['Failed', 'Payment declined', 0],
            'cancelled' => ['Failed', 'Payment cancelled', 0],
            'expired' => ['Expired', 'Payment expired', 0],
        ];

        foreach ($returns as $paymentId => [$invoiceStatus, $invoiceError, $orderStatus]) {
            $gateway->shouldReceive('getPaymentStatus')->with($paymentId, 'PaymentId')->andReturn((object) [
                'InvoiceStatus' => $invoiceStatus,
                'InvoiceError' => $invoiceError,
                'CustomerReference' => 37,
                'InvoiceDisplayValue' => '2.000 KWD',
            ]);
            DB::table('shop_orders')->where('id', 37)->update(['status' => 0]);

            $this->get('/myfatoorah/callback?paymentId='.$paymentId)->assertRedirect('/en'.self::RECEIPT);
            $this->assertGuest('web');
            $this->assertDatabaseHas('shop_orders', ['id' => 37, 'status' => $orderStatus]);
        }

        $this->get('/en'.self::RECEIPT)->assertRedirect('/en/login');
        $this->post('/en/login', $this->credentials())->assertRedirect('/en'.self::RECEIPT);
        $this->get('/en'.self::RECEIPT)->assertOk()->assertSee(self::EMAIL);
        Mail::assertNothingSent();
    }

    public function test_admin_can_still_list_and_update_customer_orders(): void
    {
        $this->prepareOrder();
        $admin = new Admin(['id' => 7, 'name' => 'Fixture Admin']);
        $this->app->instance(ResourceServer::class, Mockery::mock(ResourceServer::class));
        $this->actingAs($admin, 'api');

        $this->getJson('/api/orders')->assertOk()->assertJsonPath('success.orders.data.0.id', 37);
        $this->putJson('/api/orders/37', ['status' => 1])->assertStatus(409)->assertJson(['success' => false]);
        $this->assertDatabaseHas('shop_orders', ['id' => 37, 'status' => 0]);

        $this->putJson('/api/orders/37', ['fulfillment_status' => 'delivered'])->assertOk()->assertJson(['success' => true]);
        $this->assertDatabaseHas('shop_orders', ['id' => 37, 'status' => 0, 'fulfillment_status' => 'delivered']);

        // An admin with the same numeric ID still has no customer session.
        $this->get('/en'.self::RECEIPT)->assertRedirect('/en/login');
        $this->deleteJson('/api/orders/37')->assertOk()->assertJson(['success' => true]);
        $this->assertDatabaseMissing('shop_orders', ['id' => 37]);
    }

    public function test_signed_webhook_rejects_unlinked_legacy_invoice_without_customer_authentication(): void
    {
        $this->prepareOrder();
        config(['myfatoorah.webhook_secret_key' => 'fixture-webhook-key']);
        $data = ['CustomerReference' => 37, 'InvoiceId' => 20, 'TransactionStatus' => 'SUCCESS'];
        $signature = base64_encode(hash_hmac(
            'sha256',
            'CustomerReference=37,InvoiceId=20,TransactionStatus=SUCCESS',
            'fixture-webhook-key',
            true,
        ));

        $this->postJson('/myfatoorah/webhook', ['EventType' => 1, 'Data' => $data], [
            'MyFatoorah-Signature' => $signature,
        ])->assertStatus(409);
        $this->assertGuest('web');
    }

    public function test_payment_initiation_rejects_requests_without_the_storefront_session(): void
    {
        $this->getJson('/myfatoorah?sid=fixture')->assertUnauthorized();
    }

    public static function locales(): array
    {
        return ['English' => ['en'], 'Arabic' => ['ar']];
    }

    private function prepareOrder(string $locale = 'en'): User
    {
        if ($locale !== $this->locale) {
            $this->locale = $locale;
            $this->refreshApplication();
        }

        // Keep fixtures independent of the incomplete recovered migration set.
        DB::statement('CREATE TABLE users (id INTEGER PRIMARY KEY, name TEXT, email TEXT, password TEXT, google_id TEXT, created_at TEXT, updated_at TEXT)');
        DB::statement('CREATE TABLE shop_shipping_methods (id INTEGER PRIMARY KEY, name_en TEXT, cost NUMERIC)');
        DB::statement('CREATE TABLE shop_countries (id INTEGER PRIMARY KEY)');
        DB::statement('CREATE TABLE shop_orders (id INTEGER PRIMARY KEY, user_id INTEGER, status INTEGER, fname TEXT, lname TEXT, address_1 TEXT, city TEXT, postcode TEXT, email TEXT, shipping_method_id INTEGER, created_at TEXT, updated_at TEXT)');
        (require database_path('migrations/2026_12_13_120000_add_payment_snapshot_to_shop_orders.php'))->up();
        (require database_path('migrations/2026_12_26_120000_add_order_lifecycle_and_reconciliation_columns_to_shop_orders.php'))->up();
        config(['myfatoorah.allow_legacy_payment_return' => true]);
        DB::statement('CREATE TABLE shop_order_details (id INTEGER PRIMARY KEY, order_id INTEGER, product_id INTEGER, price NUMERIC, qty INTEGER)');
        DB::statement('CREATE TABLE shop_products (id INTEGER PRIMARY KEY)');
        DB::statement('CREATE TABLE shop_carts (id INTEGER PRIMARY KEY, user_id INTEGER, product_id INTEGER, qty INTEGER)');

        $owner = User::create([
            'id' => 7,
            'name' => 'Fixture Owner',
            'email' => self::EMAIL,
            'password' => Hash::make(self::PASSWORD),
        ]);
        DB::table('shop_shipping_methods')->insert(['id' => 1, 'name_en' => 'Fixture Delivery', 'cost' => 2]);
        DB::table('shop_orders')->insert([
            'id' => 37,
            'user_id' => $owner->id,
            'status' => 0,
            'fname' => 'Fixture',
            'lname' => 'Owner',
            'address_1' => 'Test Address',
            'city' => 'Test City',
            'postcode' => '00000',
            'email' => self::EMAIL,
            'shipping_method_id' => 1,
            'created_at' => '2026-01-01 12:00:00',
        ]);
        View::share('data', array_fill_keys([
            'address', 'address2', 'copyright', 'email', 'facebook', 'hotline',
            'instagram', 'linkedin', 'logo_image', 'whatsapp', 'youtube',
        ], ''));
        View::share('categories', []);

        return $owner;
    }

    private function credentials(): array
    {
        return ['email' => self::EMAIL, 'password' => self::PASSWORD];
    }

    private function assertPrivateNoStore(TestResponse $response): void
    {
        $headers = $response->baseResponse->headers;
        $this->assertTrue($headers->hasCacheControlDirective('private'));
        $this->assertTrue($headers->hasCacheControlDirective('no-store'));
        $this->assertFalse($headers->hasCacheControlDirective('public'));
    }
}
