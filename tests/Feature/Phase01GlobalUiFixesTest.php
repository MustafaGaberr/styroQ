<?php

namespace Tests\Feature;

use App\Models\SiteData;
use App\Repository\SiteDataRepository;
use Carbon\Carbon;
use Database\Seeders\SiteDataTableSeeder;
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
class Phase01GlobalUiFixesTest extends TestCase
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

    private function prepareGuest(string $locale): void
    {
        $this->locale = $locale;
        $this->refreshApplication();
        $this->app->instance('request', Request::create('http://localhost/'.$locale));

        View::share('data', [
            'logo_image' => 'logo.png', 'hotline' => '12345678', 'email' => 'info@example.test',
            'facebook' => '#', 'instagram' => '#', 'youtube' => '#', 'linkedin' => '#',
            'address' => 'Address 1', 'address2' => 'Address 2', 'copyright' => 'Copyright 2024',
            'whatsapp' => '12345678', 'logos' => [],
        ]);
        View::share('categories', collect([]));
    }

    private function title(string $html): string
    {
        $this->assertSame(1, preg_match_all('#<title>(.*?)</title>#s', $html, $m), 'exactly one <title> expected');

        return trim(html_entity_decode($m[1][0]));
    }

    #[DataProvider('locales')]
    public function test_auth_page_titles_are_specific_and_never_cart(string $locale): void
    {
        $this->prepareGuest($locale);
        foreach (['login' => 'web.login', 'register' => 'web.register', 'forgot-password' => 'web.forgot_password_title'] as $path => $key) {
            $response = $this->get('/'.$locale.'/'.$path);
            $response->assertOk();
            $title = $this->title($response->getContent());
            $this->assertSame('StyroQ | '.__($key), $title);
            $this->assertStringNotContainsString(__('web.cart'), $title);
            $expectedDir = $locale === 'ar' ? 'rtl' : 'ltr';
            $response->assertSee('<html class="no-js" lang="'.$locale.'" dir="'.$expectedDir.'">', false);
        }
    }

    #[DataProvider('locales')]
    public function test_register_page_has_register_button_and_no_remember_me(string $locale): void
    {
        $this->prepareGuest($locale);
        $response = $this->get('/'.$locale.'/register');
        $response->assertOk();
        $response->assertSee('btn btn-default w-100 mt-4">'.__('web.register').'</button>', false);
        $response->assertDontSee('flexCheckDefault', false);
        $response->assertDontSee(__('web.remember_me'), false);
    }

    #[DataProvider('locales')]
    public function test_login_forgot_password_link_has_a_single_question_mark(string $locale): void
    {
        $this->prepareGuest($locale);
        $html = $this->get('/'.$locale.'/login')->getContent();
        $this->assertStringNotContainsString('??', $html);
        $this->assertStringNotContainsString('؟?', $html);
        $this->assertStringContainsString(__('web.forgot_password').'</a>', $html);
        $this->assertStringContainsString('web_assets/images/icons/google-g.svg', $html);
    }

    public function test_footer_year_is_dynamic_including_2027(): void
    {
        $this->prepareGuest('en');
        DB::statement('CREATE TABLE site_data (id INTEGER PRIMARY KEY AUTOINCREMENT, key TEXT, title TEXT, value_en TEXT, value_ar TEXT, type TEXT DEFAULT "text")');
        (new SiteDataTableSeeder())->run();

        $enSeeded = SiteData::where('key', 'copyright')->firstOrFail();
        $this->assertSame('Copyright © 2026 AL-Qatami Insulation Factory. All rights reserved.', $enSeeded->value);

        View::share('data', array_merge(View::shared('data'), [
            'copyright' => $enSeeded->value,
        ]));

        Carbon::setTestNow('2026-12-27 12:00:00');
        $this->get('/en/login')
            ->assertSee('Copyright © 2026 AL-Qatami Insulation Factory. All rights reserved.', false)
            ->assertDontSee('2024');

        Carbon::setTestNow('2027-01-01 00:00:01');
        $this->get('/en/login')
            ->assertSee('Copyright © 2027 AL-Qatami Insulation Factory. All rights reserved.', false)
            ->assertDontSee('2026')
            ->assertDontSee('2024');

        // Legacy database text still replaces its year dynamically
        View::share('data', array_merge(View::shared('data'), [
            'copyright' => 'Copyrights © 2024 AL-Qatami. Reserved by AL-Qatami Insulation Factory',
        ]));
        $this->get('/en/login')
            ->assertSee('Copyrights © 2027 AL-Qatami. Reserved by AL-Qatami Insulation Factory', false)
            ->assertDontSee('2024');

        // Empty fallback in EN matches exact copyright copy
        View::share('data', array_merge(View::shared('data'), [
            'copyright' => '',
        ]));
        Carbon::setTestNow('2026-12-27 12:00:00');
        $this->get('/en/login')
            ->assertSee('Copyright © 2026 AL-Qatami Insulation Factory. All rights reserved.', false);
        Carbon::setTestNow('2027-01-01 00:00:01');
        $this->get('/en/login')
            ->assertSee('Copyright © 2027 AL-Qatami Insulation Factory. All rights reserved.', false);

        // Arabic database-driven SiteData and repository update path
        $this->locale = 'ar';
        $this->prepareGuest('ar');
        DB::statement('CREATE TABLE site_data (id INTEGER PRIMARY KEY AUTOINCREMENT, key TEXT, title TEXT, value_en TEXT, value_ar TEXT, type TEXT DEFAULT "text")');
        (new SiteDataTableSeeder())->run();

        $arSeeded = SiteData::where('key', 'copyright')->firstOrFail();
        $this->assertSame('جميع الحقوق محفوظة © 2026 لمصنع القطامي للمواد العازلة.', $arSeeded->value);

        // Verify SiteDataRepository::update() preserves localized copyright updates
        $repo = new SiteDataRepository(new SiteData());
        $updateRequest = Request::create('/api/site_data/'.$arSeeded->id, 'PUT', [
            'title' => 'copyright',
            'value_en' => 'Copyright © 2026 AL-Qatami Insulation Factory. All rights reserved.',
            'value_ar' => 'جميع الحقوق محفوظة © 2026 لمصنع القطامي للمواد العازلة.',
        ]);
        $this->assertTrue($repo->update($updateRequest, $arSeeded));
        $arUpdated = SiteData::where('key', 'copyright')->firstOrFail();

        View::share('data', array_merge(View::shared('data'), [
            'copyright' => $arUpdated->value,
        ]));

        Carbon::setTestNow('2026-12-27 12:00:00');
        $this->get('/ar/login')
            ->assertSee('جميع الحقوق محفوظة © 2026 لمصنع القطامي للمواد العازلة.', false)
            ->assertDontSee('2024');

        Carbon::setTestNow('2027-01-01 00:00:01');
        $this->get('/ar/login')
            ->assertSee('جميع الحقوق محفوظة © 2027 لمصنع القطامي للمواد العازلة.', false)
            ->assertDontSee('2026')
            ->assertDontSee('2024');

        // Empty fallback in AR matches exact copyright copy
        View::share('data', array_merge(View::shared('data'), [
            'copyright' => '',
        ]));
        Carbon::setTestNow('2026-12-27 12:00:00');
        $this->get('/ar/login')
            ->assertSee('جميع الحقوق محفوظة © 2026 لمصنع القطامي للمواد العازلة.', false);
        Carbon::setTestNow('2027-01-01 00:00:01');
        $this->get('/ar/login')
            ->assertSee('جميع الحقوق محفوظة © 2027 لمصنع القطامي للمواد العازلة.', false);

        Carbon::setTestNow();
    }

    #[DataProvider('locales')]
    public function test_sticky_contact_buttons_restore_original_icons_with_accessibility_and_contrast(string $locale): void
    {
        $this->prepareGuest($locale);
        $response = $this->get('/'.$locale.'/login');
        $response->assertSee('sticky-gmail-svg', false);
        $response->assertSee('<i class="fa-brands fa-whatsapp" aria-hidden="true"></i>', false);
        $response->assertSee('aria-label="'.__('web.gmail').'"', false);
        $response->assertSee('aria-label="'.__('web.whatsapp').'"', false);
        $response->assertSee(__('web.whatsapp'), false);
        $response->assertSee(__('web.gmail'), false);
        $response->assertSee('focus-visible', false);
        $response->assertSee('#25D366', false);
        $response->assertSee('#EA4335', false);
        $response->assertDontSee('sticky-icon-circle', false);
        $response->assertDontSee('</i> </i>', false);
        $response->assertDontSee('/public/web_assets/images/polystyrene_cursor', false);
    }

    public function test_local_svg_icon_partial_renders_logout_and_has_no_font_dependency(): void
    {
        $this->prepareGuest('en');
        foreach (['logout', 'user', 'cart'] as $name) {
            $html = view('web.partials.icon', ['name' => $name])->render();
            $this->assertStringContainsString('<svg', $html);
            $this->assertStringContainsString('aria-hidden="true"', $html);
        }

        $header = file_get_contents(resource_path('views/web/layouts/header.blade.php'));
        $this->assertStringNotContainsString('fa-door-open', $header);
        $this->assertStringContainsString("'name' => 'logout'", $header);
    }

    public function test_blog_and_checkout_links_are_locale_aware_and_not_hardcoded(): void
    {
        foreach (['web/posts/index', 'web/posts/show', 'web/categories/show', 'web/tags/show'] as $view) {
            $src = file_get_contents(resource_path('views/'.$view.'.blade.php'));
            $this->assertStringNotContainsString('href="/blogs/', $src, $view);
            $this->assertStringNotContainsString('href="/category/', $src, $view);
            $this->assertStringNotContainsString('href="/tag/', $src, $view);
            $this->assertStringNotContainsString('href="/"', $src, $view);
        }
        $this->assertStringNotContainsString('contact.html', file_get_contents(resource_path('views/web/shop/checkout.blade.php')));
        $this->assertStringNotContainsString('index.html', file_get_contents(resource_path('views/web/shop/products.blade.php')));
    }

    public function test_every_new_english_key_has_an_arabic_translation(): void
    {
        $en = require base_path('lang/en/web.php');
        $ar = require base_path('lang/ar/web.php');
        foreach (['login', 'logout', 'register', 'register_now', 'login_now', 'password', 'clear', 'add_to_cart', 'offer', 'showing_results', 'checkout', 'cart_empty', 'billing_details', 'place_order', 'copyright', 'get_quote', 'loading', 'reset_password'] as $key) {
            $this->assertArrayHasKey($key, $en);
            $this->assertArrayHasKey($key, $ar);
            $this->assertNotSame($en[$key], $ar[$key], $key.' still untranslated in Arabic');
        }
    }

    public static function locales(): array
    {
        return [['en'], ['ar']];
    }
}
