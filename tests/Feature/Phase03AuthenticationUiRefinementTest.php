<?php

namespace Tests\Feature;

use Carbon\Carbon;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Bootstrap\LoadConfiguration;
use Illuminate\Foundation\Bootstrap\SetRequestForConsole;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\View;
use Monolog\Handler\NullHandler;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Tests\TestCase;

#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
class Phase03AuthenticationUiRefinementTest extends TestCase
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
                'mail.default' => 'array',
                'debugbar.enabled' => false,
                'hashing.bcrypt.rounds' => 4,
                'logging.default' => 'null',
                'logging.channels.json' => ['driver' => 'monolog', 'handler' => NullHandler::class],
                'auth.defaults.passwords' => 'users',
                'auth.passwords.users.connection' => 'sqlite',
                'auth.passwords.users.table' => 'password_resets',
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

    private function prepareGuest(string $locale, bool $withAuthTables = false): void
    {
        $this->locale = $locale;
        $this->refreshApplication();
        $this->app->instance('request', Request::create('http://localhost/'.$locale));
        $this->seedSharedData();

        if ($withAuthTables) {
            DB::purge('sqlite');
            DB::statement('CREATE TABLE users (id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT, email TEXT UNIQUE, password TEXT, remember_token TEXT NULL, created_at TEXT NULL, updated_at TEXT NULL)');
            DB::statement('CREATE TABLE password_resets (email TEXT, token TEXT, created_at TEXT)');
            Notification::fake();
        }
    }

    private function extractFieldNames(string $html, string $formAction): array
    {
        $dom = new \DOMDocument();
        libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="utf-8" ?>'.$html);
        libxml_clear_errors();
        $xpath = new \DOMXPath($dom);

        $forms = $xpath->query('//form[contains(@action, "'.$formAction.'")]');
        $this->assertGreaterThanOrEqual(1, $forms->length, 'Expected form matching action: '.$formAction);

        $names = [];
        foreach ($xpath->query('.//input[@name]', $forms->item(0)) as $input) {
            $name = $input->getAttribute('name');
            if ($name !== '_token') {
                $names[] = $name;
            }
        }

        return $names;
    }

    public function test_scoped_phase03_stylesheet_exists_is_mirrored_and_linked_by_all_auth_views(): void
    {
        $rootCss = base_path('web_assets/css/phase03-authentication.css');
        $publicCss = base_path('public/web_assets/css/phase03-authentication.css');

        $this->assertFileExists($rootCss);
        $this->assertFileExists($publicCss);
        $this->assertSame(file_get_contents($rootCss), file_get_contents($publicCss));

        foreach ([
            'web/login.blade.php',
            'web/register.blade.php',
            'auth/forgot-password.blade.php',
            'auth/reset-password.blade.php',
        ] as $view) {
            $contents = file_get_contents(resource_path('views/'.$view));
            $this->assertStringContainsString('phase03-authentication.css?v=01', $contents, $view);
        }
    }

    #[DataProvider('locales')]
    public function test_all_auth_pages_render_scoped_card_exact_copy_field_order_and_phase01_02_features(string $locale): void
    {
        $this->prepareGuest($locale);
        $dir = $locale === 'ar' ? 'rtl' : 'ltr';
        Carbon::setTestNow('2026-12-27 12:00:00');

        $cases = [
            [
                'url' => '/'.$locale.'/login',
                'title' => 'StyroQ | '.__('web.login'),
                'action' => '/'.$locale.'/login',
                'fields' => ['email', 'password'],
                'button' => __('web.login'),
                'switch' => __('web.register_now'),
            ],
            [
                'url' => '/'.$locale.'/register',
                'title' => 'StyroQ | '.__('web.register'),
                'action' => '/'.$locale.'/register',
                'fields' => ['name', 'email', 'password', 'password_confirmation'],
                'button' => __('web.register'),
                'switch' => __('web.login_now'),
            ],
            [
                'url' => '/'.$locale.'/forgot-password',
                'title' => 'StyroQ | '.__('web.forgot_password_title'),
                'action' => '/'.$locale.'/forgot-password',
                'fields' => ['email'],
                'button' => __('web.send_reset_link'),
                'switch' => __('web.register_now'),
            ],
            [
                'url' => '/'.$locale.'/reset-password/sample-token?email=buyer@example.test',
                'title' => 'StyroQ | '.__('web.reset_password'),
                'action' => '/'.$locale.'/reset-password',
                'fields' => ['token', 'email', 'password', 'password_confirmation'],
                'button' => __('web.reset_password'),
                'switch' => __('web.register_now'),
            ],
        ];

        foreach ($cases as $case) {
            $response = $this->get($case['url']);
            $response->assertOk();
            $html = $response->getContent();

            $response->assertSee('class="coming-soon sq-auth-section typo-white section-bg-img" dir="'.$dir.'"', false);
            $response->assertSee('class="sq-auth-card"', false);
            $response->assertSee('web_assets/css/phase03-authentication.css?v=01', false);
            $response->assertSee('web_assets/css/phase02-header-footer.css?v=06', false);
            $response->assertSee('<title>'.$case['title'].'</title>', false);
            $response->assertSee(__('web.welcome_to', ['name' => 'StyroQ']), false);
            $response->assertSee('btn btn-default w-100 mt-4">'.$case['button'].'</button>', false);
            $response->assertSee('class="sq-auth-switch-link">'.$case['switch'].'</a>', false);
            $this->assertSame($case['fields'], $this->extractFieldNames($html, $case['action']), $case['url']);

            // Phase 02 header/footer intact
            $response->assertSee('<footer id="footer" class="footer footer-1 footer-bg-img" dir="'.$dir.'">', false);
            $response->assertSee('class="zmm-toggle img-before" aria-label="Menu"', false);
            $response->assertSee('2026', false);
        }

        // Login preserves Remember Me, single-question-mark Forgot Password, and Google OAuth button
        $loginHtml = $this->get('/'.$locale.'/login')->getContent();
        $this->assertStringContainsString('id="flexCheckDefault"', $loginHtml);
        $this->assertStringContainsString(__('web.remember_me'), $loginHtml);
        $this->assertStringContainsString('class="sq-auth-forgot-link">'.__('web.forgot_password').'</a>', $loginHtml);
        $this->assertStringContainsString('auth/google', $loginHtml);
        $this->assertStringContainsString('web_assets/images/icons/google-g.svg', $loginHtml);
        $this->assertStringContainsString('class="google-btn-icon"', $loginHtml);
        $this->assertStringNotContainsString('??', $loginHtml);

        // Register preserves no Remember Me
        $registerHtml = $this->get('/'.$locale.'/register')->getContent();
        $this->assertStringNotContainsString('flexCheckDefault', $registerHtml);
        $this->assertStringNotContainsString(__('web.remember_me'), $registerHtml);

        // Reset password preserves proper label-to-input associations and prefilled email/token
        $resetHtml = $this->get('/'.$locale.'/reset-password/sample-token?email=buyer@example.test')->getContent();
        $this->assertStringContainsString('for="reset-email"', $resetHtml);
        $this->assertStringContainsString('id="reset-email"', $resetHtml);
        $this->assertStringContainsString('for="reset-password"', $resetHtml);
        $this->assertStringContainsString('id="reset-password"', $resetHtml);
        $this->assertStringContainsString('for="reset-password-confirmation"', $resetHtml);
        $this->assertStringContainsString('id="reset-password-confirmation"', $resetHtml);
        $this->assertStringContainsString('name="token" value="sample-token"', $resetHtml);
        $this->assertStringContainsString('value="buyer@example.test"', $resetHtml);

        Carbon::setTestNow();
    }

    #[DataProvider('locales')]
    public function test_validation_error_and_status_states_render_accessible_indicators(string $locale): void
    {
        $this->prepareGuest($locale, true);

        // Login wrong credentials -> alert-danger + email is-invalid + aria-invalid
        $this->from('/'.$locale.'/login')
            ->post('/'.$locale.'/login', ['email' => 'missing@example.test', 'password' => 'wrongpassword'])
            ->assertRedirect('/'.$locale.'/login')
            ->assertSessionHasErrors('email');
        $loginErr = $this->get('/'.$locale.'/login');
        $loginErr->assertOk();
        $loginErr->assertSee('class="alert alert-danger" role="alert"', false);
        $loginErr->assertSee('name="email" placeholder="'.__('web.email').'" value="missing@example.test" class="form-control is-invalid"  aria-invalid="true"', false);

        // Register invalid password confirmation -> alert-danger + password & confirmation marked invalid
        $this->from('/'.$locale.'/register')
            ->post('/'.$locale.'/register', [
                'name' => 'Ahmad',
                'email' => 'new@example.test',
                'password' => 'secret123',
                'password_confirmation' => 'different',
            ])
            ->assertRedirect('/'.$locale.'/register')
            ->assertSessionHasErrors('password');
        $registerErr = $this->get('/'.$locale.'/register');
        $registerErr->assertOk();
        $registerErr->assertSee('class="alert alert-danger" role="alert"', false);
        $this->assertMatchesRegularExpression('/name="password"[^>]*is-invalid[^>]*aria-invalid="true"/', $registerErr->getContent());
        $this->assertMatchesRegularExpression('/name="password_confirmation"[^>]*is-invalid[^>]*aria-invalid="true"/', $registerErr->getContent());
        $this->assertDoesNotMatchRegularExpression('/name="email"[^>]*is-invalid/', $registerErr->getContent());

        // Forgot password invalid email -> field error + aria-invalid
        $this->from('/'.$locale.'/forgot-password')
            ->post('/'.$locale.'/forgot-password', ['email' => 'not-an-email'])
            ->assertRedirect('/'.$locale.'/forgot-password')
            ->assertSessionHasErrors('email');
        $forgotErr = $this->get('/'.$locale.'/forgot-password');
        $forgotErr->assertOk();
        $forgotErr->assertSee('sq-auth-field-error', false);
        $forgotErr->assertSee('aria-invalid="true"', false);

        // Forgot password valid email -> alert-success status banner
        $this->from('/'.$locale.'/forgot-password')
            ->post('/'.$locale.'/forgot-password', ['email' => 'buyer@example.test'])
            ->assertRedirect('/'.$locale.'/forgot-password')
            ->assertSessionHas('status', __('passwords.sent'));
        $forgotOk = $this->get('/'.$locale.'/forgot-password');
        $forgotOk->assertOk();
        $forgotOk->assertSee('class="alert alert-success" role="status"', false);
        $forgotOk->assertSee(__('passwords.sent'), false);

        // Reset password invalid password -> field error + is-invalid + aria-invalid
        $this->from('/'.$locale.'/reset-password/sample-token?email=buyer@example.test')
            ->post('/'.$locale.'/reset-password', [
                'token' => 'sample-token',
                'email' => 'buyer@example.test',
                'password' => 'short',
                'password_confirmation' => 'mismatch',
            ])
            ->assertRedirect('/'.$locale.'/reset-password/sample-token?email=buyer@example.test')
            ->assertSessionHasErrors('password');
        $resetErr = $this->get('/'.$locale.'/reset-password/sample-token?email=buyer@example.test');
        $resetErr->assertOk();
        $resetErr->assertSee('sq-auth-field-error', false);
        $this->assertMatchesRegularExpression('/id="reset-password"[^>]*is-invalid[^>]*aria-invalid="true"/', $resetErr->getContent());
        $this->assertMatchesRegularExpression('/id="reset-password-confirmation"[^>]*is-invalid[^>]*aria-invalid="true"/', $resetErr->getContent());
    }
}
