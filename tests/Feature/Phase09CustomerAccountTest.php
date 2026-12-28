<?php

namespace Tests\Feature;

use App\Http\Controllers\Web\AccountController;
use App\Mail\AccountEmailChangeNoticeMail;
use App\Mail\AccountReconfirmationMail;
use App\Mail\VerifyAccountEmailChangeMail;
use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Bootstrap\LoadConfiguration;
use Illuminate\Foundation\Bootstrap\SetRequestForConsole;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\View;
use Laravel\Socialite\Contracts\Provider;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as GoogleUser;
use Mockery;
use Monolog\Handler\NullHandler;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Tests\TestCase;

#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
class Phase09CustomerAccountTest extends TestCase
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
                'cache.limiter' => 'array',
                'mail.default' => 'array',
                'debugbar.enabled' => false,
                'hashing.bcrypt.rounds' => 4,
                'logging.default' => 'null',
                'logging.channels.json' => ['driver' => 'monolog', 'handler' => NullHandler::class],
                'myfatoorah.api_key' => '',
                'myfatoorah.webhook_secret_key' => '',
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

    private function prepareDatabase(string $locale): array
    {
        $this->locale = $locale;
        $this->refreshApplication();
        $this->app->instance('request', Request::create('http://localhost/'.$locale));

        View::share('data', [
            'logo_image' => 'logo.png',
            'hotline' => '+9651878976',
            'hotline2' => '+9651878976',
            'email' => 'info@styroq.com',
            'email2' => 'info@styroq.com',
            'facebook' => 'https://facebook.com/styroq',
            'instagram' => 'https://instagram.com/styroq',
            'youtube' => 'https://youtube.com/styroq',
            'linkedin' => 'https://linkedin.com/company/styroq',
            'address' => 'Sabhan Industrial Area',
            'address2' => 'Shuwaikh Industrial Area',
            'copyright' => 'Copyright © 2026 AL-Qatami Insulation Factory. All rights reserved.',
            'whatsapp' => '9651878976',
            'logos' => [],
        ]);
        View::share('categories', collect([
            (object) ['slug' => 'polystyrene', 'name_en' => 'Polystyrene', 'name_ar' => 'البوليسترين'],
        ]));

        DB::purge('sqlite');
        DB::statement('CREATE TABLE password_resets (email TEXT NOT NULL, token TEXT NOT NULL, created_at TEXT NULL)');
        DB::statement('CREATE TABLE users (id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT NOT NULL, email TEXT NOT NULL UNIQUE, password TEXT NULL, google_id TEXT NULL, remember_token TEXT NULL, created_at TEXT NULL, updated_at TEXT NULL)');
        DB::statement('CREATE TABLE shop_carts (id INTEGER PRIMARY KEY AUTOINCREMENT, user_id INTEGER, product_id INTEGER, qty INTEGER, created_at TEXT NULL, updated_at TEXT NULL)');
        DB::statement('CREATE TABLE shop_countries (id INTEGER PRIMARY KEY AUTOINCREMENT, name_en TEXT, name_ar TEXT)');
        DB::statement('CREATE TABLE shop_shipping_methods (id INTEGER PRIMARY KEY AUTOINCREMENT, name_en TEXT, name_ar TEXT, cost REAL)');
        DB::statement('CREATE TABLE shop_products (id INTEGER PRIMARY KEY AUTOINCREMENT, name_en TEXT, name_ar TEXT, image TEXT, price REAL, discount REAL)');
        DB::statement('CREATE TABLE shop_orders (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id INTEGER,
            country_id INTEGER,
            shipping_method_id INTEGER,
            status INTEGER DEFAULT 0,
            fname TEXT, lname TEXT, address_1 TEXT, address_2 TEXT NULL,
            city TEXT, postcode TEXT, phone TEXT, email TEXT,
            company TEXT NULL, notes TEXT NULL, mf_session TEXT NULL,
            payment_shipping REAL NULL, payment_amount REAL NULL, payment_currency TEXT NULL,
            mf_invoice_id TEXT NULL, mf_invoice_url TEXT NULL, mf_invoice_started_at TEXT NULL,
            fulfillment_status TEXT DEFAULT "open", archived_at TEXT NULL,
            mf_last_status TEXT NULL, mf_verified_at TEXT NULL, mf_invoice_expires_at TEXT NULL,
            created_at TEXT NULL, updated_at TEXT NULL
        )');
        DB::statement('CREATE TABLE shop_order_details (id INTEGER PRIMARY KEY AUTOINCREMENT, order_id INTEGER, product_id INTEGER, price REAL, qty INTEGER)');

        $now = '2026-12-20 10:00:00';
        DB::table('shop_countries')->insert(['id' => 1, 'name_en' => 'Kuwait', 'name_ar' => 'الكويت']);
        DB::table('shop_shipping_methods')->insert(['id' => 1, 'name_en' => 'Capital And Hawalli', 'name_ar' => 'العاصمة وحولي', 'cost' => 3.000]);
        DB::table('shop_products')->insert([
            ['id' => 1, 'name_en' => 'Fish Box XL', 'name_ar' => 'صندوق أسماك XL', 'image' => 'shop-1.jpg', 'price' => 4.500, 'discount' => 0],
            ['id' => 2, 'name_en' => 'Fish Box L', 'name_ar' => 'صندوق أسماك L', 'image' => 'shop-2.jpg', 'price' => 3.250, 'discount' => 10],
        ]);

        $ownerId = DB::table('users')->insertGetId([
            'name' => 'Ahmad Owner',
            'email' => 'owner@example.test',
            'password' => Hash::make('OldPassword123!'),
            'google_id' => null,
            'created_at' => '2026-05-01 09:00:00',
            'updated_at' => $now,
        ]);
        $otherId = DB::table('users')->insertGetId([
            'name' => 'Other Customer',
            'email' => 'other@example.test',
            'password' => Hash::make('OtherPass123!'),
            'google_id' => null,
            'created_at' => '2026-06-01 09:00:00',
            'updated_at' => $now,
        ]);
        $googleId = DB::table('users')->insertGetId([
            'name' => 'Nadia Google',
            'email' => 'nadia@gmail.com',
            'password' => null,
            'google_id' => 'google-sub-12345',
            'created_at' => '2026-07-01 09:00:00',
            'updated_at' => $now,
        ]);

        // Order #201: owner paid + delivered (qty 2 + qty 1 to verify price * qty line total)
        DB::table('shop_orders')->insert([
            'id' => 201, 'user_id' => $ownerId, 'country_id' => 1, 'shipping_method_id' => 1,
            'status' => 1, 'fname' => 'Ahmad', 'lname' => 'Owner',
            'address_1' => 'Block 4 Street 12', 'address_2' => 'Floor 1', 'city' => 'Salmiya',
            'postcode' => '22004', 'phone' => '+96550123456', 'email' => 'owner@example.test',
            'company' => 'StyroTest Co', 'notes' => 'Call before delivery',
            'payment_shipping' => 3.000, 'payment_amount' => 14.925, 'payment_currency' => 'KWD',
            'mf_invoice_id' => '800201', 'mf_last_status' => 'Paid',
            'fulfillment_status' => 'delivered', 'archived_at' => null,
            'created_at' => '2026-12-01 10:00:00', 'updated_at' => $now,
        ]);
        DB::table('shop_order_details')->insert([
            ['order_id' => 201, 'product_id' => 1, 'price' => 4.500, 'qty' => 2],
            ['order_id' => 201, 'product_id' => 2, 'price' => 2.925, 'qty' => 1],
        ]);

        // Order #202: owner pending with resume-payment URL
        DB::table('shop_orders')->insert([
            'id' => 202, 'user_id' => $ownerId, 'country_id' => 1, 'shipping_method_id' => 1,
            'status' => 0, 'fname' => 'Ahmad', 'lname' => 'Owner',
            'address_1' => 'Block 4 Street 12', 'city' => 'Salmiya',
            'postcode' => '22004', 'phone' => '+96550123456', 'email' => 'owner@example.test',
            'payment_shipping' => 3.000, 'payment_amount' => 7.500, 'payment_currency' => 'KWD',
            'mf_invoice_id' => '800202', 'mf_invoice_url' => 'https://demo.myfatoorah.com/KWT/ie/800202',
            'mf_last_status' => 'Pending', 'fulfillment_status' => 'open', 'archived_at' => null,
            'created_at' => '2026-12-10 10:00:00', 'updated_at' => $now,
        ]);
        DB::table('shop_order_details')->insert([
            ['order_id' => 202, 'product_id' => 1, 'price' => 4.500, 'qty' => 1],
        ]);

        // Order #203: owner archived order (must NOT appear in orders list)
        DB::table('shop_orders')->insert([
            'id' => 203, 'user_id' => $ownerId, 'country_id' => 1, 'shipping_method_id' => 1,
            'status' => 0, 'fname' => 'Ahmad', 'lname' => 'Owner',
            'address_1' => 'Block 4 Street 12', 'city' => 'Salmiya',
            'postcode' => '22004', 'phone' => '+96550123456', 'email' => 'owner@example.test',
            'payment_shipping' => 3.000, 'payment_amount' => 7.500, 'payment_currency' => 'KWD',
            'mf_invoice_id' => '800203', 'mf_last_status' => 'Expired',
            'fulfillment_status' => 'cancelled', 'archived_at' => '2026-12-15 10:00:00',
            'created_at' => '2026-11-01 10:00:00', 'updated_at' => $now,
        ]);

        // Order #204: belongs to other customer (must NEVER be visible to owner)
        DB::table('shop_orders')->insert([
            'id' => 204, 'user_id' => $otherId, 'country_id' => 1, 'shipping_method_id' => 1,
            'status' => 1, 'fname' => 'Other', 'lname' => 'Customer',
            'address_1' => 'Private Street 99', 'city' => 'Hawalli',
            'postcode' => '30001', 'phone' => '+96566998877', 'email' => 'other@example.test',
            'payment_shipping' => 3.000, 'payment_amount' => 12.000, 'payment_currency' => 'KWD',
            'mf_invoice_id' => '800204', 'mf_last_status' => 'Paid',
            'fulfillment_status' => 'delivered', 'archived_at' => null,
            'created_at' => '2026-12-18 10:00:00', 'updated_at' => $now,
        ]);

        return [
            'owner' => User::findOrFail($ownerId),
            'other' => User::findOrFail($otherId),
            'google' => User::findOrFail($googleId),
        ];
    }

    public function test_scoped_phase09_stylesheet_is_mirrored_identically(): void
    {
        $rootCss = base_path('web_assets/css/phase09-customer-account.css');
        $publicCss = base_path('public/web_assets/css/phase09-customer-account.css');

        $this->assertFileExists($rootCss);
        $this->assertFileExists($publicCss);
        $this->assertSame(file_get_contents($rootCss), file_get_contents($publicCss));

        $css = (string) file_get_contents($publicCss);
        $this->assertStringContainsString('.sq-account-page', $css);
        $this->assertStringContainsString('.sq-receipt-page', $css);
        $this->assertStringContainsString('@media print', $css);
    }

    #[DataProvider('locales')]
    public function test_guests_are_redirected_from_all_account_routes(string $locale): void
    {
        $this->prepareDatabase($locale);

        $this->get('/'.$locale.'/account')->assertRedirect('/'.$locale.'/login');
        $this->get('/'.$locale.'/account/orders')->assertRedirect('/'.$locale.'/login');
        $this->put('/'.$locale.'/account/profile', ['name' => 'Test', 'email' => 't@example.test'])
            ->assertRedirect('/'.$locale.'/login');
        $this->put('/'.$locale.'/account/password', ['password' => 'NewPassword1!', 'password_confirmation' => 'NewPassword1!'])
            ->assertRedirect('/'.$locale.'/login');
    }

    #[DataProvider('locales')]
    public function test_authenticated_header_dropdown_includes_account_and_orders_links(string $locale): void
    {
        ['owner' => $owner] = $this->prepareDatabase($locale);

        $response = $this->actingAs($owner, 'web')->get('/'.$locale.'/account');
        $response->assertOk();
        $response->assertSee('web_assets/css/phase09-customer-account.css?v=03', false);
        $response->assertSee(route('web.account.profile'), false);
        $response->assertSee(route('web.account.orders'), false);
        $response->assertSee(__('web.my_account'), false);
        $response->assertSee(__('web.my_orders'), false);
        $response->assertSee(__('web.logout'), false);
        $this->assertSame('no-store, private', $this->normalizedCacheControl($response->headers->get('Cache-Control')));
    }

    public function test_profile_update_persists_allowed_fields_and_blocks_mass_assignment_and_invalid_emails(): void
    {
        ['owner' => $owner] = $this->prepareDatabase('en');
        $originalPassword = $owner->password;

        // Invalid line-break email rejected
        $this->actingAs($owner, 'web')
            ->from('/en/account')
            ->put('/en/account/profile', [
                'name' => 'Bad Email Attempt',
                'email' => "bad\r\n@example.test",
            ])
            ->assertRedirect('/en/account')
            ->assertSessionHasErrors('email', null, 'profile');
        $this->assertSame('owner@example.test', $owner->fresh()->email);

        // Duplicate email rejected while preserving old() input
        $this->actingAs($owner, 'web')
            ->from('/en/account')
            ->put('/en/account/profile', [
                'name' => 'Preserved Name',
                'email' => 'other@example.test',
            ])
            ->assertRedirect('/en/account')
            ->assertSessionHasErrors('email', null, 'profile')
            ->assertSessionHasInput('name', 'Preserved Name');

        // Valid name-only update persists name and ignores spoofed google_id / password
        $response = $this->actingAs($owner, 'web')
            ->put('/en/account/profile', [
                'name' => 'Ahmad Updated',
                'email' => 'owner@example.test',
                'google_id' => 'attacker-injected-google-id',
                'password' => 'attacker-password',
            ]);
        $response->assertRedirect(route('web.account.profile'))
            ->assertSessionHas('account_success');
        $this->assertSame('no-store, private', $this->normalizedCacheControl($response->headers->get('Cache-Control')));

        $fresh = $owner->fresh();
        $this->assertSame('Ahmad Updated', $fresh->name);
        $this->assertSame('owner@example.test', $fresh->email);
        $this->assertNull($fresh->google_id);
        $this->assertSame($originalPassword, $fresh->password);

        // Changing email requires current_password and never switches email before verification
        $this->actingAs($owner, 'web')
            ->from('/en/account')
            ->put('/en/account/profile', [
                'name' => 'Ahmad Updated',
                'email' => 'ahmad-new@example.test',
            ])
            ->assertRedirect('/en/account')
            ->assertSessionHasErrors('current_password', null, 'profile');
        $this->assertSame('owner@example.test', $owner->fresh()->email);
    }

    public function test_password_update_requires_valid_current_password_for_password_accounts(): void
    {
        ['owner' => $owner] = $this->prepareDatabase('en');
        $originalHash = $owner->password;

        // Wrong current password rejected
        $this->actingAs($owner, 'web')
            ->from('/en/account')
            ->put('/en/account/password', [
                'current_password' => 'WrongPassword!',
                'password' => 'NewValidPass123!',
                'password_confirmation' => 'NewValidPass123!',
            ])
            ->assertRedirect('/en/account')
            ->assertSessionHasErrors('current_password', null, 'password');
        $this->assertSame($originalHash, $owner->fresh()->password);

        // Valid current password updates hash
        $this->actingAs($owner, 'web')
            ->put('/en/account/password', [
                'current_password' => 'OldPassword123!',
                'password' => 'NewValidPass123!',
                'password_confirmation' => 'NewValidPass123!',
            ])
            ->assertRedirect(route('web.account.profile'))
            ->assertSessionHas('account_success');

        $this->assertTrue(Hash::check('NewValidPass123!', $owner->fresh()->password));
    }

    public function test_google_only_user_requires_fresh_confirmation_before_setting_password_and_keeps_google_link(): void
    {
        ['google' => $googleUser] = $this->prepareDatabase('en');

        // Without fresh identity confirmation, password fields stay locked behind reconfirmation buttons
        $page = $this->actingAs($googleUser, 'web')->get('/en/account');
        $page->assertOk()
            ->assertSee(__('web.google_connected'), false)
            ->assertSee(__('web.confirm_with_google'), false)
            ->assertSee(__('web.send_reconfirm_link'), false)
            ->assertDontSee('name="current_password"', false)
            ->assertDontSee('name="password"', false);

        // Direct PUT without fresh confirmation must fail closed
        $this->actingAs($googleUser, 'web')
            ->from('/en/account')
            ->put('/en/account/password', [
                'password' => 'GoogleUserPass123!',
                'password_confirmation' => 'GoogleUserPass123!',
            ])
            ->assertRedirect('/en/account')
            ->assertSessionHasErrors('password', null, 'password');
        $this->assertNull($googleUser->fresh()->password);

        // Once freshly reconfirmed, setting password succeeds and consumes the confirmation marker
        $this->actingAs($googleUser, 'web')
            ->withSession([\App\Http\Controllers\Web\AccountController::RECONFIRMED_AT_SESSION_KEY => now()->timestamp])
            ->put('/en/account/password', [
                'password' => 'GoogleUserPass123!',
                'password_confirmation' => 'GoogleUserPass123!',
            ])
            ->assertRedirect(route('web.account.profile'))
            ->assertSessionHas('account_success')
            ->assertSessionMissing(\App\Http\Controllers\Web\AccountController::RECONFIRMED_AT_SESSION_KEY);

        $fresh = $googleUser->fresh();
        $this->assertSame('google-sub-12345', $fresh->google_id);
        $this->assertTrue(Hash::check('GoogleUserPass123!', $fresh->password));
    }

    #[DataProvider('locales')]
    public function test_order_history_shows_only_owners_non_archived_orders_with_separate_badges(string $locale): void
    {
        ['owner' => $owner, 'other' => $other] = $this->prepareDatabase($locale);

        $response = $this->actingAs($owner, 'web')->get('/'.$locale.'/account/orders');
        $response->assertOk();
        $this->assertSame('no-store, private', $this->normalizedCacheControl($response->headers->get('Cache-Control')));

        $response->assertSee('INV-201', false)
            ->assertSee('INV-202', false)
            ->assertDontSee('INV-203', false) // archived
            ->assertDontSee('INV-204', false) // other customer
            ->assertSee('data-payment-state="paid"', false)
            ->assertSee('data-fulfillment-state="delivered"', false)
            ->assertSee('data-payment-state="pending"', false)
            ->assertSee('data-fulfillment-state="open"', false)
            ->assertSee(route('web.shop.resume-payment', 202), false)
            ->assertDontSee(route('web.shop.resume-payment', 201), false)
            ->assertSee('14.925', false);

        // User with zero orders sees empty state & shop CTA
        DB::table('shop_orders')->where('user_id', $other->id)->delete();
        $emptyResponse = $this->actingAs($other, 'web')->get('/'.$locale.'/account/orders');
        $emptyResponse->assertOk()
            ->assertSee(__('web.no_orders_title'), false)
            ->assertSee(route('web.shop'), false);
    }

    #[DataProvider('locales')]
    public function test_receipt_displays_fixed_line_totals_server_amounts_and_enforces_ownership(string $locale): void
    {
        ['owner' => $owner, 'other' => $other] = $this->prepareDatabase($locale);

        $response = $this->actingAs($owner, 'web')->get('/'.$locale.'/th/orders/201');
        $response->assertOk();
        $this->assertSame('no-store, private', $this->normalizedCacheControl($response->headers->get('Cache-Control')));

        $expectedShipping = $locale === 'ar' ? 'العاصمة وحولي' : 'Capital And Hawalli';
        $expectedCountry = $locale === 'ar' ? 'الكويت' : 'Kuwait';

        $response->assertSee('web_assets/css/phase09-customer-account.css?v=03', false)
            ->assertSee('INV-201', false)
            ->assertSee('owner@example.test', false)
            ->assertSee('9.000', false) // 4.500 * 2 (previously broken bug)
            ->assertSee('2.925', false)
            ->assertSee('11.925', false) // items subtotal
            ->assertSee('3.000', false)  // shipping
            ->assertSee('14.925', false) // server-authoritative total
            ->assertSee($expectedShipping, false)
            ->assertSee($expectedCountry, false)
            ->assertSee('data-payment-state="paid"', false)
            ->assertSee('data-fulfillment-state="delivered"', false);

        // Another customer gets 404
        $denied = $this->actingAs($other, 'web')->get('/'.$locale.'/th/orders/201');
        $denied->assertNotFound()->assertDontSee('owner@example.test', false);
        $this->assertSame('no-store, private', $this->normalizedCacheControl($denied->headers->get('Cache-Control')));
    }

    public function test_verified_email_change_flow_preserves_orders_invalidates_resets_and_rotates_token(): void
    {
        ['owner' => $owner, 'other' => $other] = $this->prepareDatabase('en');
        Mail::fake();

        DB::table('password_resets')->insert([
            ['email' => 'owner@example.test', 'token' => 'old-reset-token', 'created_at' => now()->toDateTimeString()],
        ]);
        $originalRemember = $owner->remember_token;

        // Requesting email change with valid current_password sends verification mail and keeps OLD email active
        $this->actingAs($owner, 'web')
            ->put('/en/account/profile', [
                'name' => 'Ahmad Verified',
                'email' => 'new-owner@example.test',
                'current_password' => 'OldPassword123!',
            ])
            ->assertRedirect(route('web.account.profile'))
            ->assertSessionHas('account_success');

        $this->assertSame('owner@example.test', $owner->fresh()->email);
        $this->assertSame('Ahmad Verified', $owner->fresh()->name);

        $verifyUrl = null;
        Mail::assertSent(VerifyAccountEmailChangeMail::class, function (VerifyAccountEmailChangeMail $mail) use (&$verifyUrl) {
            $verifyUrl = $mail->verificationUrl;

            return $mail->hasTo('new-owner@example.test');
        });
        Mail::assertSent(AccountEmailChangeNoticeMail::class, fn ($mail) => $mail->hasTo('owner@example.test'));
        $this->assertNotNull($verifyUrl);

        // Tampered signature rejected
        $this->actingAs($owner, 'web')
            ->get($verifyUrl.'x')
            ->assertRedirect(route('web.account.profile'))
            ->assertSessionHasErrors('email', null, 'profile');
        $this->assertSame('owner@example.test', $owner->fresh()->email);

        // A valid link must also expire even if a cache backend retains its record.
        $this->travel(31)->minutes(function () use ($owner, $verifyUrl) {
            $this->actingAs($owner, 'web')->get($verifyUrl)
                ->assertSessionHasErrors('email', null, 'profile');
            $this->assertSame('owner@example.test', $owner->fresh()->email);
        });

        // Wrong user cannot verify someone else's email change
        $this->actingAs($other, 'web')
            ->get($verifyUrl)
            ->assertRedirect(route('web.account.profile'))
            ->assertSessionHasErrors('email', null, 'profile');
        $this->assertSame('owner@example.test', $owner->fresh()->email);

        // Owner clicks valid signed verification link -> email switches, tokens cleared, order email untouched
        $this->actingAs($owner, 'web')
            ->get($verifyUrl)
            ->assertRedirect(route('web.account.profile'))
            ->assertSessionHas('account_success');

        $this->assertNull(Cache::get('styroq:pending-email:'.$owner->id));
        $this->actingAs($owner->fresh(), 'web')->get($verifyUrl)
            ->assertSessionHasErrors('email', null, 'profile');

        $fresh = $owner->fresh();
        $this->assertSame('new-owner@example.test', $fresh->email);
        $this->assertNotSame($originalRemember, $fresh->remember_token);
        $this->assertSame(0, DB::table('password_resets')->where('email', 'owner@example.test')->count());
        $this->assertSame('owner@example.test', DB::table('shop_orders')->where('id', 201)->value('email'));
    }

    public function test_pending_email_change_can_be_cancelled(): void
    {
        ['owner' => $owner] = $this->prepareDatabase('en');
        Mail::fake();

        $this->actingAs($owner, 'web')->put('/en/account/profile', [
            'name' => 'Ahmad Owner',
            'email' => 'cancel-me@example.test',
            'current_password' => 'OldPassword123!',
        ])->assertRedirect(route('web.account.profile'));

        $this->assertNotNull(Cache::get('styroq:pending-email:'.$owner->id));

        $this->actingAs($owner, 'web')->delete('/en/account/email/pending')
            ->assertRedirect(route('web.account.profile'))
            ->assertSessionHas('account_success');

        $this->assertNull(Cache::get('styroq:pending-email:'.$owner->id));
        $this->assertSame('owner@example.test', $owner->fresh()->email);
    }

    public function test_google_only_account_reconfirmation_via_oauth_and_email_link(): void
    {
        ['google' => $googleUser] = $this->prepareDatabase('en');
        Mail::fake();

        // 1. Mismatched Google identity must NOT grant fresh confirmation
        $this->actingAs($googleUser, 'web')
            ->withSession([AccountController::RECONFIRM_USER_SESSION_KEY => $googleUser->id]);
        $wrongIdentity = (new GoogleUser())->setRaw(['sub' => 'wrong-sub', 'email' => 'nadia@gmail.com', 'email_verified' => true])
            ->map(['id' => 'wrong-sub', 'email' => 'nadia@gmail.com', 'name' => 'Wrong']);
        $driver = Mockery::mock(Provider::class);
        $driver->shouldReceive('user')->once()->andReturn($wrongIdentity);
        Socialite::shouldReceive('driver')->once()->with('google')->andReturn($driver);

        $this->get('/auth/google/callback')
            ->assertRedirect(route('web.account.profile'))
            ->assertSessionHasErrors('password', null, 'password')
            ->assertSessionMissing(AccountController::RECONFIRMED_AT_SESSION_KEY);

        // 2. Email one-time signed reconfirmation link works & unlocks password setup
        $this->actingAs($googleUser, 'web')
            ->post('/en/account/reconfirm/email')
            ->assertRedirect(route('web.account.profile'));

        $confirmUrl = null;
        Mail::assertSent(AccountReconfirmationMail::class, function (AccountReconfirmationMail $mail) use (&$confirmUrl) {
            $confirmUrl = $mail->confirmationUrl;

            return $mail->hasTo('nadia@gmail.com');
        });
        $this->assertNotNull($confirmUrl);

        $this->actingAs($googleUser, 'web')
            ->get($confirmUrl)
            ->assertRedirect(route('web.account.profile'))
            ->assertSessionHas(AccountController::RECONFIRMED_AT_SESSION_KEY);

        // Replay of single-use confirmation link must fail
        $this->actingAs($googleUser, 'web')
            ->get($confirmUrl)
            ->assertRedirect(route('web.account.profile'))
            ->assertSessionHasErrors('password', null, 'password');

        // Setting password now succeeds & preserves google_id
        $this->actingAs($googleUser, 'web')
            ->withSession([AccountController::RECONFIRMED_AT_SESSION_KEY => now()->timestamp])
            ->put('/en/account/password', [
                'password' => 'BrandNewPass99!',
                'password_confirmation' => 'BrandNewPass99!',
            ])
            ->assertRedirect(route('web.account.profile'))
            ->assertSessionHas('account_success');

        $fresh = $googleUser->fresh();
        $this->assertSame('google-sub-12345', $fresh->google_id);
        $this->assertTrue(Hash::check('BrandNewPass99!', $fresh->password));
    }

    public function test_account_password_update_is_rate_limited_after_repeated_failures(): void
    {
        ['owner' => $owner] = $this->prepareDatabase('en');

        for ($i = 0; $i < 5; $i++) {
            $this->actingAs($owner, 'web')
                ->from('/en/account')
                ->put('/en/account/password', [
                    'current_password' => 'WrongPass!',
                    'password' => 'NewValidPass123!',
                    'password_confirmation' => 'NewValidPass123!',
                ])
                ->assertRedirect('/en/account');
        }

        $limited = $this->actingAs($owner, 'web')
            ->put('/en/account/password', [
                'current_password' => 'WrongPass!',
                'password' => 'NewValidPass123!',
                'password_confirmation' => 'NewValidPass123!',
            ]);
        $limited->assertStatus(429);
        $this->assertSame('no-store, private', $this->normalizedCacheControl($limited->headers->get('Cache-Control')));
        $this->assertNotNull($limited->headers->get('Retry-After'));
    }

    public function test_matching_google_identity_confirms_the_account_for_ten_minutes(): void
    {
        ['google' => $user] = $this->prepareDatabase('en');
        $identity = (new GoogleUser())->map(['id' => $user->google_id, 'email' => $user->email]);
        $driver = Mockery::mock(Provider::class);
        $driver->shouldReceive('user')->once()->andReturn($identity);
        Socialite::shouldReceive('driver')->once()->with('google')->andReturn($driver);

        $this->actingAs($user, 'web')
            ->withSession([AccountController::RECONFIRM_USER_SESSION_KEY => $user->id])
            ->get('/auth/google/callback')
            ->assertRedirect(route('web.account.profile'))
            ->assertSessionMissing(AccountController::RECONFIRM_USER_SESSION_KEY)
            ->assertSessionHas(AccountController::RECONFIRMED_AT_SESSION_KEY);

        $this->travel(11)->minutes(function () use ($user) {
            $this->actingAs($user, 'web')->put('/en/account/password', [
                'password' => 'NewValidPass123!',
                'password_confirmation' => 'NewValidPass123!',
            ])->assertSessionHasErrors('password', null, 'password');
            $this->assertNull($user->fresh()->password);
        });
    }

    private function normalizedCacheControl(?string $header): string
    {
        if ($header === null) {
            return '';
        }
        $parts = array_map('trim', explode(',', strtolower($header)));
        sort($parts);

        return implode(', ', $parts);
    }
}
