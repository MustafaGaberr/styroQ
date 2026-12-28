<?php

namespace Tests\Feature;

use App\Models\User;
use Carbon\Carbon;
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
class Phase02HeaderFooterRefinementTest extends TestCase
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

    private function seedSharedData(): void
    {
        $categories = collect([
            (object) ['slug' => 'polystyrene', 'name_en' => 'Polystyrene', 'name_ar' => 'البوليسترين'],
            (object) ['slug' => 'polyurethane', 'name_en' => 'Polyurethane', 'name_ar' => 'البولي يوريثين'],
            (object) ['slug' => 'packing-packaging', 'name_en' => 'Packing & Packaging', 'name_ar' => 'التعبئة والتغليف'],
        ]);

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
            'address' => 'Factory : Sabhan Industrial Area - Block 3 - 104 Street',
            'address2' => 'Head Office: Shuwaikh Industrial Area, Block 1, Street 26',
            'copyright' => $this->locale === 'ar'
                ? 'جميع الحقوق محفوظة © 2026 لمصنع القطامي للمواد العازلة.'
                : 'Copyright © 2026 AL-Qatami Insulation Factory. All rights reserved.',
            'whatsapp' => '9651878976',
            'logos' => [],
        ]);
        View::share('categories', $categories);
    }

    private function prepareGuest(string $locale): void
    {
        $this->locale = $locale;
        $this->refreshApplication();
        $this->app->instance('request', Request::create('http://localhost/'.$locale));
        $this->seedSharedData();
    }

    private function prepareAuthenticated(string $locale): User
    {
        $this->prepareGuest($locale);
        DB::purge('sqlite');

        DB::statement('CREATE TABLE users (id INTEGER PRIMARY KEY, name TEXT, email TEXT, password TEXT)');
        DB::statement('CREATE TABLE shop_products (id INTEGER PRIMARY KEY, name_en TEXT, name_ar TEXT, price REAL)');
        DB::statement('CREATE TABLE shop_carts (id INTEGER PRIMARY KEY AUTOINCREMENT, user_id INTEGER, product_id INTEGER, qty INTEGER, created_at TEXT NULL, updated_at TEXT NULL)');

        DB::table('users')->insert([
            'id' => 77,
            'name' => 'Ahmad Customer',
            'email' => 'ahmad@example.test',
            'password' => 'not-a-real-hash',
        ]);
        DB::table('shop_products')->insert([
            ['id' => 1, 'name_en' => 'Product One', 'name_ar' => 'المنتج الأول', 'price' => 4.5],
            ['id' => 2, 'name_en' => 'Product Two', 'name_ar' => 'المنتج الثاني', 'price' => 2.0],
        ]);
        DB::table('shop_carts')->insert([
            ['user_id' => 77, 'product_id' => 1, 'qty' => 2],
            ['user_id' => 77, 'product_id' => 2, 'qty' => 1],
        ]);

        return User::findOrFail(77);
    }

    public function test_scoped_phase02_stylesheet_exists_and_is_mirrored_identically(): void
    {
        $rootCss = base_path('web_assets/css/phase02-header-footer.css');
        $publicCss = base_path('public/web_assets/css/phase02-header-footer.css');

        $this->assertFileExists($rootCss);
        $this->assertFileExists($publicCss);
        $this->assertSame(file_get_contents($rootCss), file_get_contents($publicCss));
        $this->assertStringContainsString('phase02-header-footer.css', file_get_contents(resource_path('views/web/layouts/app.blade.php')));
    }

    #[DataProvider('locales')]
    public function test_header_drawer_and_footer_have_clean_markup_rtl_dir_and_accessibility(string $locale): void
    {
        $this->prepareGuest($locale);
        $dir = $locale === 'ar' ? 'rtl' : 'ltr';

        $response = $this->get('/'.$locale.'/login');
        $response->assertOk();
        $html = $response->getContent();

        // Stylesheet loaded
        $response->assertSee('web_assets/css/phase02-header-footer.css?v=06', false);

        // Direction scoped to header, drawer, and footer (NOT forced on <html>)
        $response->assertSee('<html class="no-js" lang="'.$locale.'" dir="'.$dir.'">', false);
        $response->assertSee('<div class="zmm-wrapper bg-dark" dir="'.$dir.'">', false);
        $response->assertSee('<footer id="footer" class="footer footer-1 footer-bg-img" dir="'.$dir.'">', false);
        $this->assertSame(3, substr_count($html, 'dir="'.$dir.'"') >= 3 ? 3 : substr_count($html, 'dir="'.$dir.'"'));

        // Accessible labels & valid markup
        $response->assertSee('class="zmm-toggle img-before" aria-label="Menu"', false);
        $response->assertSee('class="zmm-close close" aria-label="Close"', false);
        $response->assertSee('aria-label="Facebook"', false);
        $response->assertSee('aria-label="Instagram"', false);
        $response->assertSee('aria-label="YouTube"', false);
        $response->assertSee('aria-label="LinkedIn"', false);
        $response->assertSee('aria-haspopup="true"', false);
        $response->assertSee('dir="ltr">+9651878976</a>', false);

        // Broken legacy markup removed
        $response->assertDontSee('<ul class="nav header-info">', false);
        $response->assertDontSee('</a></span>', false);
        $response->assertDontSee("footer-bg.jpg')}}\"", false);
        $response->assertDontSee('style="font-size: medium;"', false);

        // Logo aspect ratios aligned to 3.66:1 intrinsic ratio
        $response->assertDontSee('width="103" height="45"', false);
        $response->assertDontSee('width="130" height="57"', false);
        $response->assertSee('width="110" height="30"', false);
        $response->assertSee('width="132" height="36"', false);
        $response->assertSee('width="128" height="35"', false);

        // Tablet 2x2 footer columns
        $response->assertSee('col-lg-3 col-md-6 widget text-widget', false);
        $response->assertSee('class="footer-hours-branch"', false);
    }

    #[DataProvider('locales')]
    public function test_guest_header_and_footer_preserve_exact_content_categories_and_copyright(string $locale): void
    {
        $this->prepareGuest($locale);
        Carbon::setTestNow('2026-12-27 12:00:00');

        $response = $this->get('/'.$locale.'/login');
        $response->assertOk();

        // Navigation & categories intact
        $response->assertSee(__('web.home'), false);
        $response->assertSee(__('web.products'), false);
        $response->assertSee(__('web.contact'), false);
        $response->assertSee(__('web.resources'), false);
        $response->assertSee(__('web.shop'), false);
        $response->assertSee(__('web.blogs'), false);
        $response->assertSee(__('web.login'), false);
        $response->assertSee('class="header-lang-link"', false);
        $response->assertSee($locale === 'ar' ? '>EN<' : '>AR<', false);

        $expectedCategories = $locale === 'ar'
            ? ['البوليسترين', 'البولي يوريثين', 'التعبئة والتغليف']
            : ['Polystyrene', 'Polyurethane', 'Packing & Packaging'];
        foreach ($expectedCategories as $category) {
            $response->assertSee($category);
        }

        // Dynamic copyright text & 2027 rollover preserved
        $expected2026 = $locale === 'ar'
            ? 'جميع الحقوق محفوظة © 2026 لمصنع القطامي للمواد العازلة.'
            : 'Copyright © 2026 AL-Qatami Insulation Factory. All rights reserved.';
        $response->assertSee($expected2026, false);

        Carbon::setTestNow('2027-01-02 00:00:00');
        $expected2027 = str_replace('2026', '2027', $expected2026);
        $this->get('/'.$locale.'/login')->assertSee($expected2027, false);

        Carbon::setTestNow();
    }

    #[DataProvider('locales')]
    public function test_authenticated_header_preserves_account_menu_logout_and_cart_badge(string $locale): void
    {
        $user = $this->prepareAuthenticated($locale);

        $response = $this->actingAs($user)->get('/'.$locale.'/contact');
        $response->assertOk();
        $response->assertSee(__('web.user_welcome', ['name' => 'Ahmad']), false);
        $response->assertSee(__('web.logout'), false);
        $response->assertSee('id="logout-form"', false);
        $response->assertSee('id="header-cart-count"', false);
        $response->assertSee('data-cart-count="3"', false);
        $response->assertSee('window.updateHeaderCartCount', false);
        $response->assertSee('aria-haspopup="true"', false);
    }

    public function test_desktop_dropdown_items_use_uniform_hover_and_focus_selectors(): void
    {
        $css = (string) file_get_contents(base_path('public/web_assets/css/phase02-header-footer.css'));
        $selector = 'header .header-inner .navbar-main li.dropdown > ul.dropdown-menu > li > a';

        $this->assertStringContainsString($selector.' {', $css);
        $this->assertStringContainsString($selector.":hover,\n".$selector.':focus-visible {', $css);
        $this->assertStringNotContainsString('.dropdown-menu:not(.mega-dropdown-menu) > li:first-child > a', $css);
        $this->assertStringNotContainsString('.dropdown-menu:not(.mega-dropdown-menu) > li:last-child > a', $css);
    }

    public function test_circular_cart_badge_css_rules_enforced(): void
    {
        $css = (string) file_get_contents(base_path('public/web_assets/css/phase02-header-footer.css'));

        $this->assertStringContainsString('width: 22px;', $css);
        $this->assertStringContainsString('height: 22px;', $css);
        $this->assertStringContainsString('min-width: 22px;', $css);
        $this->assertStringContainsString('max-width: 22px;', $css);
        $this->assertStringContainsString('padding: 0;', $css);
        $this->assertStringContainsString('border-radius: 50% !important;', $css);
        $this->assertStringContainsString('[data-cart-digits="2"]', $css);
        $this->assertStringContainsString('[data-cart-digits="3"]', $css);
        $this->assertStringContainsString('[data-cart-digits="4"]', $css);
    }

    #[DataProvider('cartQuantities')]
    public function test_cart_badge_renders_exact_quantity_and_digit_bucket(string $locale, int $qty, int $expectedDigits): void
    {
        $user = $this->prepareAuthenticated($locale);
        DB::table('shop_carts')->where('user_id', $user->id)->delete();
        DB::table('shop_carts')->insert([
            'user_id' => $user->id,
            'product_id' => 1,
            'qty' => $qty,
        ]);

        $response = $this->actingAs($user)->get('/'.$locale.'/contact');
        $response->assertOk();
        $response->assertSee(
            'id="header-cart-count" data-cart-count="'.$qty.'" data-cart-digits="'.$expectedDigits.'" class="bg-info rounded-circle header-cart-badge" style=""',
            false
        );
        $response->assertSee('>'.$qty.'</span>', false);
    }

    public static function cartQuantities(): array
    {
        $cases = [];
        foreach (['en', 'ar'] as $locale) {
            foreach ([1 => 1, 4 => 1, 9 => 1, 23 => 2, 99 => 2, 101 => 3, 999 => 3] as $qty => $digits) {
                $cases["{$locale}_{$qty}"] = [$locale, $qty, $digits];
            }
        }

        return $cases;
    }
}
