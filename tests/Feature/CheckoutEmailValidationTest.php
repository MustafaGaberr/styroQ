<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Bootstrap\LoadConfiguration;
use Illuminate\Foundation\Bootstrap\SetRequestForConsole;
use Illuminate\Http\Request;
use Illuminate\Mail\Transport\ArrayTransport;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Mockery;
use Monolog\Handler\NullHandler;
use Tests\TestCase;

#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
class CheckoutEmailValidationTest extends TestCase
{
    private const CUSTOMER_EMAIL = 'customer@example.test';

    private string $locale = 'en';
    private int $gatewayCalls = 0;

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
                'mail.default' => 'array',
                'mail.from' => ['address' => 'store@example.test', 'name' => 'Test Store'],
                'mail.to' => null,
                'myfatoorah.api_key' => '',
                'myfatoorah.test_mode' => true,
                'myfatoorah.save_card' => false,
            ]);
        });
        $app->afterBootstrapping(SetRequestForConsole::class, function ($app) {
            $app->instance('request', Request::create('http://localhost/'.$this->locale));
        });
        $app->make(Kernel::class)->bootstrap();

        return $app;
    }

    #[DataProvider('malformedAddresses')]
    public function test_email_line_breaks_are_rejected_before_checkout_side_effects(string $locale, string $email): void
    {
        $transport = $this->prepareCheckout($locale);
        $response = $this->postJson('/'.$locale.'/checkout', $this->checkoutDetails($email));

        $this->assertSame(
            ['status' => 422, 'orders' => 0, 'gatewayCalls' => 0, 'messages' => 0, 'cartItems' => 1],
            [
                'status' => $response->getStatusCode(),
                'orders' => DB::table('shop_orders')->count(),
                'gatewayCalls' => $this->gatewayCalls,
                'messages' => $transport->messages()->count(),
                'cartItems' => DB::table('shop_carts')->count(),
            ],
        );
        $response->assertJsonValidationErrors('email');
    }

    public function test_browser_checkout_redirects_with_an_email_error_and_preserves_the_cart(): void
    {
        $transport = $this->prepareCheckout('en');

        $this->from('/en/checkout')
            ->post('/en/checkout', $this->checkoutDetails(self::CUSTOMER_EMAIL."\r\n"))
            ->assertRedirect('/en/checkout')
            ->assertSessionHasErrors('email');

        $this->assertDatabaseCount('shop_orders', 0);
        $this->assertDatabaseCount('shop_carts', 1);
        $this->assertSame(0, $this->gatewayCalls);
        $this->assertCount(0, $transport->messages());
    }

    #[DataProvider('locales')]
    public function test_valid_checkout_creates_an_order_and_notifies_the_approved_recipients(string $locale): void
    {
        $transport = $this->prepareCheckout($locale);

        $this->post('/'.$locale.'/checkout', $this->checkoutDetails(' '.self::CUSTOMER_EMAIL.' '))
            ->assertOk()
            ->assertSee('<html lang="'.$locale.'">', false);
        $this->assertDatabaseHas('shop_orders', [
            'user_id' => 42,
            'email' => self::CUSTOMER_EMAIL,
            'mf_session' => 'fixture-checkout-session',
            'status' => 0,
        ]);
        $this->assertDatabaseHas('shop_order_details', ['product_id' => 1, 'qty' => 2]);
        $this->assertDatabaseCount('shop_carts', 0);
        $this->assertSame(2, $this->gatewayCalls);

        $recipients = $transport->messages()->map(function ($sent) {
            return array_map(fn ($address) => $address->getAddress(), $sent->getOriginalMessage()->getTo());
        })->all();
        $this->assertSame([
            [self::CUSTOMER_EMAIL],
            ['i.ibrahim@styroq.com'],
            ['i.abbas@styroq.com'],
        ], $recipients);
    }

    public static function locales(): array
    {
        return ['English' => ['en'], 'Arabic' => ['ar']];
    }

    public static function malformedAddresses(): iterable
    {
        foreach (self::locales() as $language => [$locale]) {
            foreach ([
                'carriage return' => "\"test\r name\"@example.test",
                'line feed' => "\"test\n name\"@example.test",
                'CRLF' => "\"test\r\n name\"@example.test",
                'header-shaped input' => "\"test\r\n X-Checkout-Fixture: marker\"@example.test",
                'leading CR' => "\r".self::CUSTOMER_EMAIL,
                'trailing LF' => self::CUSTOMER_EMAIL."\n",
                'trailing CRLF' => self::CUSTOMER_EMAIL."\r\n",
            ] as $case => $email) {
                yield $language.' '.$case => [$locale, $email];
            }
        }
    }

    private function prepareCheckout(string $locale): ArrayTransport
    {
        if ($locale !== $this->locale) {
            $this->locale = $locale;
            $this->refreshApplication();
        }

        // Minimal recovered checkout schema, in memory only.
        DB::statement('CREATE TABLE users (id INTEGER PRIMARY KEY)');
        DB::table('users')->insert(['id' => 42]);
        DB::statement('CREATE TABLE shop_countries (id INTEGER PRIMARY KEY)');
        DB::statement('CREATE TABLE shop_shipping_methods (id INTEGER PRIMARY KEY, name_en TEXT, cost NUMERIC)');
        DB::statement('CREATE TABLE shop_products (id INTEGER PRIMARY KEY, name_en TEXT, name_ar TEXT, image TEXT, price NUMERIC, discount NUMERIC)');
        DB::statement('CREATE TABLE shop_carts (id INTEGER PRIMARY KEY, user_id INTEGER, product_id INTEGER, qty INTEGER)');
        DB::statement('CREATE TABLE shop_orders (id INTEGER PRIMARY KEY, user_id INTEGER, country_id INTEGER, shipping_method_id INTEGER, status INTEGER DEFAULT 0, fname TEXT, lname TEXT, email TEXT, phone TEXT, address_1 TEXT, address_2 TEXT, company TEXT, city TEXT, postcode TEXT, notes TEXT, mf_session TEXT, created_at TEXT, updated_at TEXT)');
        (require database_path('migrations/2026_12_13_120000_add_payment_snapshot_to_shop_orders.php'))->up();
        (require database_path('migrations/2026_12_26_120000_add_order_lifecycle_and_reconciliation_columns_to_shop_orders.php'))->up();
        config(['myfatoorah.allow_legacy_payment_return' => true]);
        DB::statement('CREATE TABLE shop_order_details (id INTEGER PRIMARY KEY, order_id INTEGER, product_id INTEGER, price NUMERIC, qty INTEGER)');
        DB::table('shop_countries')->insert(['id' => 1]);
        DB::table('shop_shipping_methods')->insert(['id' => 1, 'name_en' => 'Fixture Delivery', 'cost' => 2]);
        DB::table('shop_products')->insert([
            'id' => 1, 'name_en' => 'Fixture Product', 'name_ar' => 'Fixture Product',
            'image' => 'fixture.jpg', 'price' => 10, 'discount' => 20,
        ]);
        DB::table('shop_carts')->insert(['user_id' => 42, 'product_id' => 1, 'qty' => 2]);
        $this->actingAs(new User(['id' => 42]), 'web');

        $transport = Mail::mailer()->getSymfonyTransport();
        $this->assertInstanceOf(ArrayTransport::class, $transport);
        $gateway = Mockery::mock('overload:MyFatoorah\Library\API\Payment\MyFatoorahPaymentEmbedded');
        $gateway->shouldReceive('getCheckoutGateways')->with(18.0, 'KWD', false)->andReturnUsing(function () {
            $this->gatewayCalls++;
            return ['all' => [['PaymentMethodId' => 1]]];
        });
        $gateway->shouldReceive('getEmbeddedSession')->with('')->andReturnUsing(function () use ($transport) {
            $this->gatewayCalls++;
            $this->assertCount(0, $transport->messages());
            return (object) ['SessionId' => 'fixture-checkout-session'];
        });
        Mockery::mock('alias:MyFatoorah\Library\MyFatoorah')->shouldReceive('getMFCountries')->andReturn([
            config('myfatoorah.country_iso') => ['testPortal' => 'https://gateway.example.test', 'portal' => 'https://gateway.example.test'],
        ]);

        return $transport;
    }

    private function checkoutDetails(string $email): array
    {
        return [
            'fname' => 'Fixture', 'lname' => 'Customer', 'email' => $email,
            'phone' => '12345678', 'address_1' => 'Test address', 'city' => 'Test city',
            'postcode' => '00000', 'country_id' => 1, 'shipping_method_id' => 1,
        ];
    }
}
