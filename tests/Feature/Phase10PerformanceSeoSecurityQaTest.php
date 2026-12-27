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
class Phase10PerformanceSeoSecurityQaTest extends TestCase
{
    private string $locale = 'en';

    public function createApplication()
    {
        $app = require __DIR__.'/../../bootstrap/app.php';
        $app->afterBootstrapping(LoadConfiguration::class, function ($app) {
            $app['config']->set([
                'app.key' => 'base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA=',
                'app.url' => 'http://127.0.0.1:8100',
                'app.canonical_url' => 'https://styroq.com',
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
            $app->instance('request', Request::create('http://127.0.0.1:8100/'.$this->locale));
        });
        $app->make(Kernel::class)->bootstrap();

        return $app;
    }

    public static function locales(): array
    {
        return [['en'], ['ar']];
    }

    public function test_phase10_assets_and_robots_are_mirrored_identically(): void
    {
        $pairs = [
            ['web_assets/css/phase10-final-qa.css', 'public/web_assets/css/phase10-final-qa.css'],
            ['web_assets/js/custom.js', 'public/web_assets/js/custom.js'],
            ['web_assets/images/polystyrene_cursor_imresizer.png', 'public/web_assets/images/polystyrene_cursor_imresizer.png'],
            ['web_assets/images/icons/google-g.svg', 'public/web_assets/images/icons/google-g.svg'],
            ['robots.txt', 'public/robots.txt'],
        ];

        foreach ($pairs as [$a, $b]) {
            $pathA = base_path($a);
            $pathB = base_path($b);
            $this->assertFileExists($pathA, $a);
            $this->assertFileExists($pathB, $b);
            $this->assertSame(file_get_contents($pathA), file_get_contents($pathB), "Mirror mismatch: {$a} vs {$b}");
        }

        $robots = (string) file_get_contents(base_path('public/robots.txt'));
        $this->assertStringContainsString('Disallow: /*/account', $robots);
        $this->assertStringContainsString('Disallow: /*/cart', $robots);
        $this->assertStringContainsString('Disallow: /*/checkout', $robots);
        $this->assertStringContainsString('Disallow: /*/th/orders/', $robots);
        $this->assertStringContainsString('Sitemap: https://styroq.com/sitemap.xml', $robots);
    }

    #[DataProvider('locales')]
    public function test_homepage_has_seo_canonical_hreflang_organization_schema_skip_link_and_youtube_facade(string $locale): void
    {
        $this->prepareStorefrontDb($locale);
        $dir = $locale === 'ar' ? 'rtl' : 'ltr';

        $response = $this->get('/'.$locale)->assertOk();
        $html = $response->getContent();

        $response->assertSee('<html class="no-js" lang="'.$locale.'" dir="'.$dir.'">', false);
        $response->assertSee('<meta name="robots" content="index, follow">', false);
        $response->assertSee('<link rel="canonical" href="https://styroq.com/'.$locale.'">', false);
        $response->assertSee('<link rel="alternate" hreflang="en" href="https://styroq.com/en">', false);
        $response->assertSee('<link rel="alternate" hreflang="ar" href="https://styroq.com/ar">', false);
        $response->assertSee('<link rel="alternate" hreflang="x-default" href="https://styroq.com/en">', false);
        $response->assertDontSee('rel="canonical" href="http://127.0.0.1', false);
        $response->assertDontSee('hreflang="en" href="http://127.0.0.1', false);
        $response->assertDontSee('eval(function(p,a,c,k,e,r)', false);
        $response->assertDontSee('color_panel.css', false);
        $response->assertDontSee('popper.min.js', false);
        $response->assertDontSee('jquery.themepunch.', false);
        $response->assertDontSee('href="javascript:void(0);"', false);

        // Accessibility landmark & skip link
        $response->assertSee('class="sq-skip-link"', false);
        $response->assertSee('<main id="main-content">', false);

        // Organization structured data
        $response->assertSee('"@type":"Organization"', false);
        $response->assertSee('https://styroq.com/'.$locale, false);

        // YouTube lite facade (no eager iframe src in initial HTML)
        $response->assertSee('class="sq-video-poster"', false);
        $response->assertSee('class="sq-video-play-btn"', false);
        $this->assertStringNotContainsString('<iframe src="https://www.youtube.com/embed/', $html);

        // First hero slide is prioritized, not rs-lazyload
        $response->assertSee('fetchpriority="high"', false);
    }

    #[DataProvider('locales')]
    public function test_shop_product_has_kwd_offer_json_ld_lazy_model_viewer_and_no_global_revslider(string $locale): void
    {
        $this->prepareStorefrontDb($locale);

        $response = $this->get('/'.$locale.'/shop/1')->assertOk();
        $html = $response->getContent();

        $response->assertSee('"priceCurrency": "KWD"', false);
        $response->assertSee('"price": "9.000"', false); // discounted price of 10.000 with 10% off
        $response->assertDontSee('"priceCurrency": "kwt"', false);
        $response->assertSee('"@type":"BreadcrumbList"', false);
        $response->assertSee('<link rel="canonical" href="https://styroq.com/'.$locale.'/shop/1">', false);

        // Revolution Slider is NOT loaded on product details pages
        $response->assertDontSee('rs-plugin/css/home-3/rs6.css', false);
        $response->assertDontSee('rs-plugin/js/home-3/rs6.min.js', false);

        // model-viewer script is lazy-loaded via IntersectionObserver, not eager module tag
        $response->assertSee('<model-viewer', false);
        $response->assertSee('loading="lazy"', false);
        $response->assertSee('IntersectionObserver', false);
        $response->assertSee('tabindex="0"', false);
        $this->assertStringNotContainsString('<script type="module" src="https://unpkg.com/@google/model-viewer', $html);
    }

    public function test_blog_post_has_blogposting_schema_and_clean_production_canonical(): void
    {
        $this->prepareStorefrontDb('en');

        $response = $this->get('/en/blogs/eps-guide')->assertOk();
        $response->assertSee('"@type":"BlogPosting"', false);
        $response->assertSee('"@type":"BreadcrumbList"', false);
        $response->assertSee('<meta property="og:type" content="article">', false);
        $response->assertSee('<link rel="canonical" href="https://styroq.com/en/blogs/eps-guide">', false);
        $response->assertDontSee('rs-plugin/js/home-3/rs6.min.js', false);
    }

    public function test_sitemap_and_feeds_output_valid_xml_with_production_urls(): void
    {
        $this->prepareStorefrontDb('en');

        $sitemap = $this->get('/sitemap.xml')->assertOk();
        $xml = simplexml_load_string($sitemap->getContent());
        $this->assertNotFalse($xml, 'Sitemap must be valid XML');
        $sitemap->assertSee('https://styroq.com/en', false)
            ->assertSee('https://styroq.com/ar', false)
            ->assertSee('https://styroq.com/en/blogs/eps-guide', false)
            ->assertDontSee('draft-post', false)
            ->assertDontSee('127.0.0.1', false)
            ->assertDontSee('/account', false)
            ->assertDontSee('/cart', false)
            ->assertDontSee('/checkout', false);

        $merchant = $this->get('/merchant-feed.xml')->assertOk();
        $mXml = simplexml_load_string($merchant->getContent());
        $this->assertNotFalse($mXml, 'Merchant feed must be valid XML');
        $merchant->assertSee('9.000 KWD', false)
            ->assertSee('https://styroq.com/en/shop/1', false)
            ->assertDontSee(' kwt<', false);

        $fb = $this->get('/facebook-feed.xml')->assertOk();
        $this->assertNotFalse(simplexml_load_string($fb->getContent()), 'Facebook feed must be valid XML');
    }

    #[DataProvider('locales')]
    public function test_branded_404_page_has_no_hosting_placeholder_and_sets_noindex(string $locale): void
    {
        $this->prepareStorefrontDb($locale);

        $response = $this->get('/'.$locale.'/non-existent-page-xyz');
        $response->assertNotFound();
        $response->assertSee('<meta name="robots" content="noindex, nofollow">', false);
        $response->assertSee('404', false);
        $response->assertSee(__('web.back_to_home'), false);
        $response->assertSee(__('web.visit_shop'), false);
        $response->assertDontSee('Sorry! This  <span class="id-color"> Bage</span>', false);
        $response->assertDontSee('enter domain name', false);
        $response->assertDontSee('$4.99/year', false);
    }

    public function test_private_pages_emit_noindex_nofollow_and_private_no_store_headers(): void
    {
        ['owner' => $owner, 'other' => $other, 'google' => $google] = $this->prepareStorefrontDb('en');

        $account = $this->actingAs($owner, 'web')->get('/en/account')->assertOk();
        $account->assertSee('<meta name="robots" content="noindex, nofollow">', false);
        $this->assertSame('no-store, private', $this->normalizedCacheControl($account->headers->get('Cache-Control')));

        $googleAccount = $this->actingAs($google, 'web')->get('/en/account')->assertOk();
        $googleAccount->assertSee('web_assets/images/icons/google-g.svg', false);

        $denied = $this->actingAs($other, 'web')->get('/en/th/orders/501')->assertNotFound();
        $denied->assertDontSee('owner@example.test', false)
            ->assertDontSee('enter domain name', false);
        $this->assertSame('no-store, private', $this->normalizedCacheControl($denied->headers->get('Cache-Control')));

        $login = $this->get('/en/login')->assertOk();
        $login->assertSee('<meta name="robots" content="noindex, nofollow">', false);
    }

    public function test_verified_email_change_flow_preserves_orders_invalidates_resets_and_rotates_token(): void
    {
        ['owner' => $owner, 'other' => $other] = $this->prepareStorefrontDb('en');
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

        $fresh = $owner->fresh();
        $this->assertSame('new-owner@example.test', $fresh->email);
        $this->assertNotSame($originalRemember, $fresh->remember_token);
        $this->assertSame(0, DB::table('password_resets')->where('email', 'owner@example.test')->count());
        $this->assertSame('owner@example.test', DB::table('shop_orders')->where('id', 501)->value('email'));
    }

    public function test_pending_email_change_can_be_cancelled(): void
    {
        ['owner' => $owner] = $this->prepareStorefrontDb('en');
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
        ['google' => $googleUser] = $this->prepareStorefrontDb('en');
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
        ['owner' => $owner] = $this->prepareStorefrontDb('en');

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

    private function prepareStorefrontDb(string $locale): array
    {
        $this->locale = $locale;
        $this->refreshApplication();
        $this->app->instance('request', Request::create('http://127.0.0.1:8100/'.$locale));

        DB::purge('sqlite');
        DB::statement('CREATE TABLE users (id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT NOT NULL, email TEXT NOT NULL UNIQUE, password TEXT NULL, google_id TEXT NULL, remember_token TEXT NULL, created_at TEXT NULL, updated_at TEXT NULL)');
        DB::statement('CREATE TABLE password_resets (email TEXT NOT NULL, token TEXT NOT NULL, created_at TEXT NULL)');
        DB::statement('CREATE TABLE site_data (id INTEGER PRIMARY KEY AUTOINCREMENT, key TEXT, value_en TEXT, value_ar TEXT)');
        DB::statement('CREATE TABLE product_categories (id INTEGER PRIMARY KEY AUTOINCREMENT, slug TEXT, name_en TEXT, name_ar TEXT, image TEXT, description_en TEXT, description_ar TEXT)');
        DB::statement('CREATE TABLE products (id INTEGER PRIMARY KEY AUTOINCREMENT, category_id INTEGER, slug TEXT, name_en TEXT, name_ar TEXT, image TEXT, description_en TEXT, description_ar TEXT, order_id INTEGER)');
        DB::statement('CREATE TABLE shop_categories (id INTEGER PRIMARY KEY AUTOINCREMENT, name_en TEXT, name_ar TEXT)');
        DB::statement('CREATE TABLE shop_products (id INTEGER PRIMARY KEY AUTOINCREMENT, category_id INTEGER, name_en TEXT, name_ar TEXT, description_en TEXT, description_ar TEXT, image TEXT, price REAL, discount REAL, box_models TEXT NULL, sku TEXT NULL, brand TEXT NULL, gtin TEXT NULL, mpn TEXT NULL)');
        DB::statement('CREATE TABLE shop_product_images (id INTEGER PRIMARY KEY AUTOINCREMENT, product_id INTEGER, image TEXT)');
        DB::statement('CREATE TABLE shop_carts (id INTEGER PRIMARY KEY AUTOINCREMENT, user_id INTEGER, product_id INTEGER, qty INTEGER, created_at TEXT NULL, updated_at TEXT NULL)');
        DB::statement('CREATE TABLE shop_countries (id INTEGER PRIMARY KEY AUTOINCREMENT, name_en TEXT, name_ar TEXT)');
        DB::statement('CREATE TABLE shop_shipping_methods (id INTEGER PRIMARY KEY AUTOINCREMENT, name_en TEXT, name_ar TEXT, cost REAL)');
        DB::statement('CREATE TABLE shop_orders (id INTEGER PRIMARY KEY AUTOINCREMENT, user_id INTEGER, country_id INTEGER, shipping_method_id INTEGER, status INTEGER DEFAULT 0, fname TEXT, lname TEXT, address_1 TEXT, address_2 TEXT NULL, city TEXT, postcode TEXT, phone TEXT, email TEXT, company TEXT NULL, notes TEXT NULL, mf_session TEXT NULL, payment_shipping REAL NULL, payment_amount REAL NULL, payment_currency TEXT NULL, mf_invoice_id TEXT NULL, mf_invoice_url TEXT NULL, mf_invoice_started_at TEXT NULL, fulfillment_status TEXT DEFAULT "open", archived_at TEXT NULL, mf_last_status TEXT NULL, mf_verified_at TEXT NULL, mf_invoice_expires_at TEXT NULL, created_at TEXT NULL, updated_at TEXT NULL)');
        DB::statement('CREATE TABLE shop_order_details (id INTEGER PRIMARY KEY AUTOINCREMENT, order_id INTEGER, product_id INTEGER, price REAL, qty INTEGER)');
        DB::statement('CREATE TABLE post_categories (id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT, name_en TEXT NULL, slug TEXT, meta_title TEXT NULL, meta_description TEXT NULL)');
        DB::statement('CREATE TABLE tags (id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT, slug TEXT)');
        DB::statement('CREATE TABLE posts (id INTEGER PRIMARY KEY AUTOINCREMENT, author_id INTEGER, category_id INTEGER, title TEXT, title_en TEXT NULL, slug TEXT, excerpt TEXT NULL, excerpt_en TEXT NULL, body TEXT, body_en TEXT NULL, image TEXT NULL, meta_title TEXT NULL, meta_title_en TEXT NULL, meta_description TEXT NULL, meta_description_en TEXT NULL, meta_keywords TEXT NULL, canonical_url TEXT NULL, status TEXT, published_at TEXT NULL, views INTEGER DEFAULT 0, created_at TEXT NULL, updated_at TEXT NULL)');
        DB::statement('CREATE TABLE post_tag (post_id INTEGER, tag_id INTEGER)');

        $ownerId = DB::table('users')->insertGetId([
            'name' => 'Ahmad Owner',
            'email' => 'owner@example.test',
            'password' => Hash::make('OldPassword123!'),
            'google_id' => null,
            'remember_token' => 'initial-token',
            'created_at' => '2026-05-01 09:00:00',
            'updated_at' => '2026-12-20 10:00:00',
        ]);
        $otherId = DB::table('users')->insertGetId([
            'name' => 'Other Customer',
            'email' => 'other@example.test',
            'password' => Hash::make('OtherPass123!'),
            'google_id' => null,
            'created_at' => '2026-06-01 09:00:00',
            'updated_at' => '2026-12-20 10:00:00',
        ]);
        $googleId = DB::table('users')->insertGetId([
            'name' => 'Nadia Google',
            'email' => 'nadia@gmail.com',
            'password' => null,
            'google_id' => 'google-sub-12345',
            'created_at' => '2026-07-01 09:00:00',
            'updated_at' => '2026-12-20 10:00:00',
        ]);

        DB::table('product_categories')->insert([
            ['id' => 1, 'slug' => 'polystyrene', 'name_en' => 'Polystyrene', 'name_ar' => 'البوليسترين', 'image' => 'c1.jpg', 'description_en' => 'EPS solutions', 'description_ar' => 'حلول EPS'],
        ]);
        DB::table('products')->insert([
            ['id' => 1, 'category_id' => 1, 'slug' => 'eps-pipe-insulation', 'name_en' => 'EPS Pipe Insulation', 'name_ar' => 'عازل أنابيب EPS', 'image' => 'p1.jpg', 'description_en' => 'Pipe insulation', 'description_ar' => 'عزل أنابيب', 'order_id' => 1],
        ]);
        DB::table('shop_categories')->insert(['id' => 1, 'name_en' => 'Thermal Boxes', 'name_ar' => 'صناديق حرارية']);
        DB::table('shop_products')->insert([
            ['id' => 1, 'category_id' => 1, 'name_en' => 'Fish Box XL', 'name_ar' => 'صندوق أسماك XL', 'description_en' => '<p>Insulated box</p>', 'description_ar' => '<p>صندوق معزول</p>', 'image' => 'box.jpg', 'price' => 10.0, 'discount' => 10, 'box_models' => 'fish_xl.glb'],
        ]);
        DB::table('shop_countries')->insert(['id' => 1, 'name_en' => 'Kuwait', 'name_ar' => 'الكويت']);
        DB::table('shop_shipping_methods')->insert(['id' => 1, 'name_en' => 'Capital And Hawalli', 'name_ar' => 'العاصمة وحولي', 'cost' => 3.0]);
        DB::table('shop_orders')->insert([
            'id' => 501, 'user_id' => $ownerId, 'country_id' => 1, 'shipping_method_id' => 1,
            'status' => 1, 'fname' => 'Ahmad', 'lname' => 'Owner', 'address_1' => 'Street 1',
            'city' => 'Salmiya', 'postcode' => '22004', 'phone' => '+96550123456',
            'email' => 'owner@example.test', 'payment_shipping' => 3.0, 'payment_amount' => 12.0,
            'payment_currency' => 'KWD', 'mf_last_status' => 'Paid', 'fulfillment_status' => 'delivered',
            'created_at' => '2026-12-01 10:00:00', 'updated_at' => '2026-12-01 10:00:00',
        ]);
        DB::table('shop_order_details')->insert(['order_id' => 501, 'product_id' => 1, 'price' => 9.0, 'qty' => 1]);

        DB::table('post_categories')->insert(['id' => 1, 'name' => 'أدلة', 'name_en' => 'Guides', 'slug' => 'guides']);
        DB::table('posts')->insert([
            ['author_id' => $ownerId, 'category_id' => 1, 'title' => 'دليل العزل', 'title_en' => 'EPS Guide', 'slug' => 'eps-guide', 'excerpt' => 'ملخص', 'excerpt_en' => 'Summary', 'body' => '<p>محتوى</p>', 'body_en' => '<p>Content</p>', 'status' => 'published', 'published_at' => now()->subDay()->toDateTimeString(), 'created_at' => now()->toDateTimeString(), 'updated_at' => now()->toDateTimeString()],
            ['author_id' => $ownerId, 'category_id' => 1, 'title' => 'مسودة', 'title_en' => 'Draft', 'slug' => 'draft-post', 'excerpt' => 'draft', 'excerpt_en' => 'draft', 'body' => '<p>d</p>', 'body_en' => '<p>d</p>', 'status' => 'draft', 'published_at' => null, 'created_at' => now()->toDateTimeString(), 'updated_at' => now()->toDateTimeString()],
        ]);

        View::share('data', [
            'logo_image' => 'logo.png',
            'header_image' => 'h1.jpg',
            'header_image2' => 'h2.jpg',
            'header_image3' => '',
            'header_image4' => '',
            'home_title_1' => 'StyroQ EPS',
            'home_title_2' => 'StyroQ PU',
            'about_us_image' => 'about.png',
            'about_us_title' => 'AL-Qatami Insulation Factory',
            'about_us_description' => '<p>Insulation solutions in Kuwait.</p>',
            'video1_link' => 'dQw4w9WgXcQ',
            'video2_link' => 'dQw4w9WgXcQ',
            'video3_link' => 'dQw4w9WgXcQ',
            'video4_link' => 'dQw4w9WgXcQ',
            'hotline' => '+9651878976',
            'email' => 'info@styroq.com',
            'facebook' => 'https://facebook.com/styroq',
            'instagram' => 'https://instagram.com/styroq',
            'youtube' => 'https://youtube.com/styroq',
            'linkedin' => 'https://linkedin.com/company/styroq',
            'address' => 'Sabhan Industrial Area, Kuwait',
            'address2' => 'Shuwaikh Industrial Area, Kuwait',
            'copyright' => 'Copyright © 2026 AL-Qatami Insulation Factory. All rights reserved.',
            'whatsapp' => '9651878976',
            'logos' => [],
        ]);
        View::share('categories', \App\Models\ProductCategory::all());

        return [
            'owner' => User::findOrFail($ownerId),
            'other' => User::findOrFail($otherId),
            'google' => User::findOrFail($googleId),
        ];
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
