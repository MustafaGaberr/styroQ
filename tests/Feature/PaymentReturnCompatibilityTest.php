<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Bootstrap\LoadConfiguration;
use Illuminate\Foundation\Bootstrap\SetRequestForConsole;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\View;
use Mockery;
use Monolog\Handler\NullHandler;
use Tests\TestCase;

class PaymentReturnCompatibilityTest extends TestCase
{
    private const EMAIL = 'receipt-owner@example.test';
    private const PASSWORD = 'receipt-test-password';
    private const RECEIPT = '/th/orders/37';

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
    public function test_owner_can_view_the_existing_receipt(string $locale): void
    {
        $owner = $this->prepareOrder($locale);
        $this->actingAs($owner, 'web');

        $this->get('/'.$locale.self::RECEIPT)
            ->assertOk()->assertSee('INV-37')->assertSee(self::EMAIL);
    }

    public function test_normal_login_still_redirects_to_the_shop(): void
    {
        $this->prepareOrder();
        $this->get('/en/checkout')->assertRedirect('/en/login');
        $this->post('/en/login', $this->credentials())->assertRedirect('/en/shop');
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

        DB::table('shop_orders')->where('id', 37)->update(['status' => 1]);
        $this->get('/myfatoorah/callback?paymentId=failed')->assertRedirect('/en'.self::RECEIPT);
        $this->assertDatabaseHas('shop_orders', ['id' => 37, 'status' => 1]);

        $gateway->shouldReceive('getPaymentStatus')->with('mismatch', 'PaymentId')->andReturn((object) [
            'InvoiceStatus' => 'Paid',
            'CustomerReference' => 37,
            'InvoiceDisplayValue' => '1.000 KWD',
        ]);
        DB::table('shop_orders')->where('id', 37)->update(['status' => 0]);
        $this->get('/myfatoorah/callback?paymentId=mismatch')->assertStatus(422);
        $this->assertDatabaseHas('shop_orders', ['id' => 37, 'status' => 0]);

        Mail::assertNothingSent();
    }

    #[DataProvider('kuwaitiPaymentReturns')]
    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function test_payment_return_checks_the_invoice_against_the_order_snapshot(
        string $merchantCountry,
        array $invoiceOverrides,
        int $expectedResponse,
        int $expectedOrderStatus,
        string $orderCurrency = 'KWD',
    ): void {
        $this->prepareOrder();
        config([
            'myfatoorah.allow_legacy_payment_return' => false,
            'myfatoorah.country_iso' => $merchantCountry,
        ]);
        DB::table('shop_orders')->where('id', 37)->update([
            'payment_amount' => '0.510',
            'payment_currency' => $orderCurrency,
            'mf_invoice_id' => '730001',
        ]);
        Mail::fake();

        // Keep the verified response shape and currency label with synthetic IDs and amount.
        $invoice = (object) array_replace([
            'InvoiceId' => 730001,
            'InvoiceStatus' => 'Paid',
            'CustomerReference' => '37',
            'InvoiceValue' => 0.510,
            'InvoiceDisplayValue' => '0.510 KD',
        ], $invoiceOverrides);
        Mockery::mock('overload:MyFatoorah\Library\API\Payment\MyFatoorahPaymentStatus')
            ->shouldReceive('getPaymentStatus')->once()->with('fixture-payment', 'PaymentId')->andReturn($invoice);

        $response = $this->get('/myfatoorah/callback?paymentId=fixture-payment')->assertStatus($expectedResponse);
        if ($expectedResponse === 302) {
            $response->assertRedirect('/en'.self::RECEIPT);
        }

        $this->assertDatabaseHas('shop_orders', ['id' => 37, 'status' => $expectedOrderStatus]);
        Mail::assertNothingSent();
    }

    public static function kuwaitiPaymentReturns(): array
    {
        return [
            'verified KD label' => ['KWT', [], 302, 1],
            'standard KWD label' => ['KWT', ['InvoiceDisplayValue' => '0.510 KWD'], 302, 1],
            'KD from a different merchant country' => ['BHR', [], 422, 0],
            'KD for a different order currency' => ['KWT', [], 422, 0, 'BHD'],
            'another currency' => ['KWT', ['InvoiceDisplayValue' => '0.510 USD'], 422, 0],
            'one fils mismatch' => ['KWT', ['InvoiceDisplayValue' => '0.511 KD'], 422, 0],
            'invalid fractional precision' => ['KWT', ['InvoiceDisplayValue' => '0.5100 KD'], 422, 0],
            'another invoice' => ['KWT', ['InvoiceId' => 730002], 422, 0],
            'invalid order reference' => ['KWT', ['CustomerReference' => '037'], 422, 0],
            'another order reference' => ['KWT', ['CustomerReference' => '38'], 404, 0],
            'pending payment' => ['KWT', ['InvoiceStatus' => 'Pending'], 302, 0],
        ];
    }

    public function test_webhook_with_empty_secret_returns_404_without_updating_order(): void
    {
        $this->prepareOrder();
        $this->postJson('/myfatoorah/webhook', [
            'EventType' => 1,
            'Data' => ['CustomerReference' => 37, 'TransactionStatus' => 'SUCCESS'],
        ])->assertNotFound();
        $this->assertDatabaseHas('shop_orders', ['id' => 37, 'status' => 0]);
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
}
