<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Bootstrap\LoadConfiguration;
use Illuminate\Foundation\Bootstrap\SetRequestForConsole;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\View;
use Mockery;
use Monolog\Handler\NullHandler;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Tests\TestCase;

#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
class Phase07CheckoutUiRefinementTest extends TestCase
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

    public static function locales(): array
    {
        return [['en'], ['ar']];
    }

    public function test_phase07_stylesheet_exists_is_mirrored_and_cache_busted(): void
    {
        $rel = 'web_assets/css/phase07-checkout.css';
        $rootPath = base_path($rel);
        $publicPath = base_path('public/'.$rel);

        $this->assertFileExists($rootPath);
        $this->assertFileExists($publicPath);
        $this->assertSame(file_get_contents($rootPath), file_get_contents($publicPath));

        $checkoutView = (string) file_get_contents(resource_path('views/web/shop/checkout.blade.php'));
        $this->assertStringContainsString('phase07-checkout.css?v=05', $checkoutView);
        $this->assertStringNotContainsString('input, select{', $checkoutView);
    }

    public function test_phase07_css_includes_scoped_grid_sticky_summary_shipping_cards_and_validation_states(): void
    {
        $css = (string) file_get_contents(base_path('public/web_assets/css/phase07-checkout.css'));

        $this->assertStringContainsString('.sq-checkout-header', $css);
        $this->assertStringContainsString('.sq-checkout-page .sq-checkout-grid', $css);
        $this->assertStringContainsString('position: sticky;', $css);
        $this->assertStringContainsString('.sq-checkout-page .sq-shipping-card', $css);
        $this->assertStringContainsString('.sq-checkout-page .sq-shipping-card.is-selected', $css);
        $this->assertStringContainsString('.sq-checkout-page .sq-checkout-savings-banner', $css);
        $this->assertStringContainsString('.sq-checkout-page .sq-checkout-submit-btn', $css);
        $this->assertStringContainsString('.sq-checkout-page .sq-field-error', $css);
        $this->assertStringContainsString('.sq-checkout-page .sq-checkout-error-summary', $css);
        $this->assertStringContainsString('overflow-x: clip;', $css);
        $this->assertStringContainsString('[dir="rtl"]', $css);
        $this->assertStringContainsString('padding-bottom: 84px;', $css);
    }

    #[DataProvider('locales')]
    public function test_guest_is_redirected_from_checkout_to_login(string $locale): void
    {
        $this->prepareDatabase($locale, emptyCart: true);

        $this->get('/'.$locale.'/checkout')
            ->assertRedirect(route('web.login.show'));
    }

    #[DataProvider('locales')]
    public function test_authenticated_user_with_empty_cart_is_redirected_to_cart(string $locale): void
    {
        $user = $this->prepareDatabase($locale, emptyCart: true);

        $this->actingAs($user)->get('/'.$locale.'/checkout')
            ->assertRedirect(route('web.cart.index'));
    }

    #[DataProvider('locales')]
    public function test_populated_checkout_renders_refined_layout_fields_totals_and_contracts(string $locale): void
    {
        $user = $this->prepareDatabase($locale);
        $dir = $locale === 'ar' ? 'rtl' : 'ltr';

        $response = $this->actingAs($user)->get('/'.$locale.'/checkout');
        $response->assertOk();

        // Scoped Phase 07 layout & breadcrumb
        $response->assertSee('web_assets/css/phase07-checkout.css?v=05', false);
        $response->assertSee('class="page-title-wrap typo-white sq-checkout-header" dir="'.$dir.'"', false);
        $response->assertSee('class="content-wrapper pad-none sq-checkout-page" id="cart-app" dir="'.$dir.'"', false);
        $response->assertSee('class="sq-checkout-grid"', false);
        $response->assertSee('class="sq-checkout-summary-card"', false);
        $response->assertSee('href="'.route('web.cart.index').'"', false);

        // All 12 checkout field names + accessible autocomplete & inputmode
        foreach ([
            'name="fname"',
            'name="lname"',
            'name="company"',
            'name="country_id"',
            'name="city"',
            'name="address_1"',
            'name="address_2"',
            'name="postcode"',
            'name="phone"',
            'name="email"',
            'name="notes"',
            'name="shipping_method_id"',
            'autocomplete="given-name"',
            'autocomplete="family-name"',
            'autocomplete="organization"',
            'autocomplete="country-name"',
            'autocomplete="address-level2"',
            'autocomplete="address-line1"',
            'autocomplete="address-line2"',
            'autocomplete="postal-code"',
            'autocomplete="tel"',
            'autocomplete="email"',
            'type="tel"',
            'inputmode="numeric"',
        ] as $snippet) {
            $response->assertSee($snippet, false);
        }

        // Selectable shipping cards & integer-fils server-authoritative totals
        // Cart: product #1 (10.000 x 1 = 10000 fils) + product #2 (5.000 x 2, 20% off -> 8000 fils)
        // Original subtotal = 20000 fils, Discounted subtotal = 18000 fils, Savings = 2000 fils
        $response->assertSee('sq-shipping-card', false);
        $response->assertSee('serverOriginalSubtotalFils: 20000', false);
        $response->assertSee('serverDiscountedSubtotalFils: 18000', false);
        $response->assertSee('serverDiscountSavingsFils: 2000', false);
        $response->assertSee('sq-checkout-savings-banner', false);

        // Expected savings wording in locale (Blade @json escapes Arabic as \uXXXX)
        $expectedSavingsPhrase = $locale === 'ar' ? 'أنت توفّر' : "You're saving";
        $expectedJsonFragment = trim((string) json_encode($expectedSavingsPhrase), '"');
        $response->assertSee($expectedJsonFragment, false);

        // Double-submit guard, pageshow reset, toast integration & form action preserved
        $response->assertSee('action="'.route('web.invoice.url').'"', false);
        $response->assertSee('@submit="handleSubmit($event)"', false);
        $response->assertSee(':disabled="submitting"', false);
        $response->assertSee("window.addEventListener('pageshow'", false);
        $response->assertSee('window.styroqToast', false);
        $response->assertSee('id: \'checkout-submit\'', false);

        // No fake payment-success toast on checkout page
        $response->assertDontSee('Payment successful', false);
    }

    #[DataProvider('locales')]
    public function test_invalid_checkout_submission_preserves_old_input_and_renders_inline_errors(string $locale): void
    {
        $user = $this->prepareDatabase($locale);

        $response = $this->actingAs($user)
            ->from('/'.$locale.'/checkout')
            ->followingRedirects()
            ->post('/'.$locale.'/checkout', [
                'fname' => 'CustomEditedName',
                'lname' => '',
                'email' => 'not-an-email',
                'phone' => '',
                'address_1' => 'Block 4 Street 9',
                'city' => 'Salmiya',
                'postcode' => '00123',
                'country_id' => 1,
                'shipping_method_id' => 1,
                'notes' => 'Leave at reception',
            ]);

        $response->assertOk();
        $this->assertDatabaseCount('shop_orders', 0);
        $this->assertDatabaseCount('shop_carts', 2);

        // Persistent error summary & per-field inline errors rendered
        $response->assertSee('class="sq-checkout-error-summary"', false);
        $response->assertSee('class="sq-field-error"', false);
        $response->assertSee('aria-invalid="true"', false);
        $response->assertSee('hasOldInput: true', false);
        $response->assertSee('CustomEditedName', false);
        $response->assertSee('Leave at reception', false);
        $response->assertSee('00123', false);
        $response->assertSee("id: 'checkout-errors'", false);
    }

    #[DataProvider('locales')]
    public function test_mocked_gateway_failure_redirects_to_cart_with_persistent_payment_error(string $locale): void
    {
        $user = $this->prepareDatabase($locale);

        $gateway = Mockery::mock('overload:MyFatoorah\Library\API\Payment\MyFatoorahPaymentEmbedded');
        $gateway->shouldReceive('getCheckoutGateways')->andThrow(new \Exception('Gateway unreachable'));

        $response = $this->actingAs($user)
            ->from('/'.$locale.'/checkout')
            ->post('/'.$locale.'/checkout', [
                'fname' => 'Buyer',
                'lname' => 'Customer',
                'email' => 'buyer@example.test',
                'phone' => '12345678',
                'address_1' => 'Block 1 Street 1',
                'city' => 'Kuwait City',
                'postcode' => '00000',
                'country_id' => 1,
                'shipping_method_id' => 1,
            ]);

        $response->assertRedirect(route('web.cart.index'));
        $response->assertSessionHasErrors('payment');
        $this->assertDatabaseCount('shop_orders', 0);
        $this->assertDatabaseCount('shop_carts', 2);

        $cartPage = $this->actingAs($user)->get('/'.$locale.'/cart');
        $cartPage->assertOk();
        $cartPage->assertSee('Payment is temporarily unavailable.', false);
        $cartPage->assertSee('role="alert"', false);
        $cartPage->assertSee("id: 'payment-error'", false);
    }

    #[DataProvider('locales')]
    public function test_mocked_valid_checkout_creates_order_with_exact_total_and_renders_responsive_myfatoorah_view(string $locale): void
    {
        $user = $this->prepareDatabase($locale);
        $dir = $locale === 'ar' ? 'rtl' : 'ltr';

        $gateway = Mockery::mock('overload:MyFatoorah\Library\API\Payment\MyFatoorahPaymentEmbedded');
        // Cart discounted subtotal (18.000) + express shipping (2.500) = 20.500 KWD
        $gateway->shouldReceive('getCheckoutGateways')->with(20.5, 'KWD', false)->once()->andReturn([
            'all' => [['PaymentMethodId' => 1]],
            'cards' => [
                (object) [
                    'PaymentMethodId' => 1,
                    'PaymentMethodCode' => 'kn',
                    'PaymentMethodEn' => 'KNET',
                    'PaymentMethodAr' => 'كي نت',
                    'ImageUrl' => 'https://gateway.example.test/knet.png',
                    'GatewayData' => [
                        'GatewayTotalAmount' => '20.500',
                        'GatewayCurrency' => 'KWD',
                    ],
                ],
            ],
        ]);
        $gateway->shouldReceive('getEmbeddedSession')->with('')->once()->andReturn(
            (object) ['SessionId' => 'phase07-mock-session']
        );
        Mockery::mock('alias:MyFatoorah\Library\MyFatoorah')->shouldReceive('getMFCountries')->andReturn([
            config('myfatoorah.country_iso') => [
                'testPortal' => 'https://gateway.example.test',
                'portal' => 'https://gateway.example.test',
            ],
        ]);

        Mail::fake();

        $response = $this->actingAs($user)->post('/'.$locale.'/checkout', [
            'fname' => 'Buyer',
            'lname' => 'Customer',
            'email' => 'buyer@example.test',
            'phone' => '12345678',
            'address_1' => 'Block 1 Street 1',
            'city' => 'Kuwait City',
            'postcode' => '00000',
            'country_id' => 1,
            'shipping_method_id' => 2,
        ]);

        $response->assertOk();
        $response->assertSee('<html lang="'.$locale.'">', false);
        $response->assertSee('<meta name="viewport" content="width=device-width, initial-scale=1.0">', false);
        $response->assertSee('<body dir="'.$dir.'">', false);
        $response->assertSee('id="mf-paymentGateways"', false);
        $response->assertSee('id="mf-cards"', false);
        $response->assertSee('vendors/myfatoorah/js/checkout.js', false);
        $response->assertSee('function mfCallback(response)', false);

        $this->assertDatabaseHas('shop_orders', [
            'user_id' => 42,
            'shipping_method_id' => 2,
            'payment_amount' => '20.500',
            'payment_shipping' => 2.5,
            'payment_currency' => 'KWD',
            'mf_session' => 'phase07-mock-session',
            'status' => 0,
        ]);
        $this->assertDatabaseCount('shop_carts', 0);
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
        DB::statement('CREATE TABLE shop_products (id INTEGER PRIMARY KEY, category_id INTEGER, name_en TEXT, name_ar TEXT, description_en TEXT, description_ar TEXT, image TEXT, price NUMERIC, discount NUMERIC, box_models TEXT)');
        DB::statement('CREATE TABLE shop_carts (id INTEGER PRIMARY KEY AUTOINCREMENT, user_id INTEGER, product_id INTEGER, qty INTEGER, created_at TEXT NULL, updated_at TEXT NULL)');
        DB::statement('CREATE TABLE shop_countries (id INTEGER PRIMARY KEY, name_en TEXT, name_ar TEXT)');
        DB::statement('CREATE TABLE shop_shipping_methods (id INTEGER PRIMARY KEY, name_en TEXT, name_ar TEXT, cost NUMERIC)');
        DB::statement('CREATE TABLE shop_orders (id INTEGER PRIMARY KEY AUTOINCREMENT, user_id INTEGER, country_id INTEGER, shipping_method_id INTEGER, status INTEGER DEFAULT 0, fname TEXT, lname TEXT, email TEXT, phone TEXT, address_1 TEXT, address_2 TEXT, company TEXT, city TEXT, postcode TEXT, notes TEXT, mf_session TEXT, created_at TEXT, updated_at TEXT)');
        (require database_path('migrations/2026_12_13_120000_add_payment_snapshot_to_shop_orders.php'))->up();
        (require database_path('migrations/2026_12_26_120000_add_order_lifecycle_and_reconciliation_columns_to_shop_orders.php'))->up();
        DB::statement('CREATE TABLE shop_order_details (id INTEGER PRIMARY KEY AUTOINCREMENT, order_id INTEGER, product_id INTEGER, price NUMERIC, qty INTEGER)');
        DB::statement('CREATE TABLE sliders (id INTEGER PRIMARY KEY AUTOINCREMENT, image TEXT, page TEXT)');
        DB::statement('CREATE TABLE site_data (id INTEGER PRIMARY KEY AUTOINCREMENT, key TEXT, value TEXT)');
        DB::statement('CREATE TABLE product_categories (id INTEGER PRIMARY KEY AUTOINCREMENT, name_en TEXT, name_ar TEXT, slug TEXT)');

        DB::table('users')->insert([
            'id' => 42,
            'name' => 'Buyer Customer',
            'email' => 'buyer@example.test',
            'password' => 'not-a-real-hash',
        ]);

        DB::table('shop_countries')->insert([
            ['id' => 1, 'name_en' => 'Kuwait', 'name_ar' => 'الكويت'],
        ]);

        DB::table('shop_shipping_methods')->insert([
            ['id' => 1, 'name_en' => 'Standard Delivery', 'name_ar' => 'توصيل قياسي', 'cost' => 1.5],
            ['id' => 2, 'name_en' => 'Express Delivery', 'name_ar' => 'توصيل سريع', 'cost' => 2.5],
        ]);

        DB::table('shop_categories')->insert([
            ['id' => 1, 'name_en' => 'Thermal Boxes', 'name_ar' => 'صناديق حرارية'],
        ]);

        DB::table('shop_products')->insert([
            [
                'id' => 1,
                'category_id' => 1,
                'name_en' => 'Fish Box XL',
                'name_ar' => 'صندوق سمك XL',
                'description_en' => 'desc',
                'description_ar' => 'وصف',
                'image' => 'box1.jpg',
                'price' => 10.000,
                'discount' => 0,
                'box_models' => null,
            ],
            [
                'id' => 2,
                'category_id' => 1,
                'name_en' => 'Heavy Duty Insulated Seafood Transport Box XL',
                'name_ar' => 'صندوق نقل المأكولات البحرية المعزول حرارياً مقاس XL',
                'description_en' => 'desc',
                'description_ar' => 'وصف',
                'image' => 'box2.jpg',
                'price' => 5.000,
                'discount' => 20,
                'box_models' => null,
            ],
        ]);

        if (! $emptyCart) {
            DB::table('shop_carts')->insert([
                ['user_id' => 42, 'product_id' => 1, 'qty' => 1],
                ['user_id' => 42, 'product_id' => 2, 'qty' => 2],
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
