<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Cache\ArrayStore;
use Illuminate\Cache\Repository;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Bootstrap\LoadConfiguration;
use Illuminate\Foundation\Bootstrap\RegisterProviders;
use Illuminate\Foundation\Bootstrap\SetRequestForConsole;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;
use Monolog\Handler\NullHandler;
use Tests\TestCase;

class AuthenticationRateLimitTest extends TestCase
{
    private const EMAIL = 'customer@example.test';
    private const PASSWORD = 'fixture-password';
    private const IP = '192.0.2.10';

    private string $locale = 'en';
    private ?ArrayStore $rateCache = null;

    public function createApplication()
    {
        $this->rateCache ??= new ArrayStore();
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
                'cache.limiter' => 'auth_fixture',
                'cache.stores.auth_fixture' => ['driver' => 'auth_fixture'],
                'debugbar.enabled' => false,
                'hashing.bcrypt.rounds' => 4,
                'logging.default' => 'null',
                'logging.channels.json' => ['driver' => 'monolog', 'handler' => NullHandler::class],
                'mail.default' => 'array',
                'auth.passwords.users.connection' => 'sqlite',
            ]);
        });
        $app->afterBootstrapping(RegisterProviders::class, function ($app) {
            // Route boot is locale-specific. Both app boots use the same isolated limiter store.
            $store = $this->rateCache;
            $app['cache']->extend('auth_fixture', fn () => new Repository($store));
        });
        $app->afterBootstrapping(SetRequestForConsole::class, function ($app) {
            $app->instance('request', Request::create('http://localhost/'.$this->locale));
        });
        $app->make(Kernel::class)->bootstrap();

        return $app;
    }

    public function test_customer_limit_is_shared_between_locales_and_ip_addresses_for_the_same_account(): void
    {
        $this->prepareAccounts();
        $this->freezeTime();
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->customerLogin()->assertUnprocessable();
        }

        $this->locale = 'ar';
        $this->refreshApplication();
        $this->prepareAccounts();
        $this->assertThrottled($this->customerLogin('  CUSTOMER@EXAMPLE.TEST  ', '192.0.2.20'), 60);
        $this->assertThrottled($this->customerLogin("cust\u{00F3}mer@example.test", '192.0.2.21'), 60);
        $this->customerLogin('other@example.test', self::IP, self::PASSWORD)->assertRedirect('/ar/shop');
        $this->assertAuthenticated('web');
    }

    public function test_successful_customer_login_clears_the_account_counter(): void
    {
        $this->prepareAccounts();
        $this->freezeTime();
        for ($attempt = 0; $attempt < 4; $attempt++) {
            $this->customerLogin()->assertUnprocessable();
        }
        $this->customerLogin(self::EMAIL, self::IP, self::PASSWORD)->assertRedirect('/en/shop');

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->customerLogin()->assertUnprocessable();
        }
        $this->assertThrottled($this->customerLogin(), 60);

        $this->travel(61)->seconds();
        $this->customerLogin(self::EMAIL, self::IP, self::PASSWORD)->assertRedirect('/en/shop');
    }

    public function test_invalid_input_counts_toward_ip_limit_and_untrusted_forwarded_headers_do_not_bypass_it(): void
    {
        $this->prepareAccounts();
        $this->freezeTime();
        for ($attempt = 1; $attempt <= 60; $attempt++) {
            $this->withServerVariables(['REMOTE_ADDR' => self::IP])
                ->postJson('/en/login', [], ['X-Forwarded-For' => '198.51.100.'.$attempt])
                ->assertUnprocessable();
        }

        $this->assertThrottled($this->customerLogin('other@example.test'), 60);
        $this->customerLogin('other@example.test', '192.0.2.99', self::PASSWORD)->assertRedirect('/en/shop');
    }

    public function test_admin_limit_is_independent_and_returns_json_without_an_accept_header(): void
    {
        $this->prepareAccounts();
        $this->freezeTime();
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->postJson('/api/login', ['email' => self::EMAIL, 'password' => 'incorrect-password'])
                ->assertUnauthorized();
        }
        $response = $this->post('/api/login', ['email' => strtoupper(self::EMAIL), 'password' => 'incorrect-password']);
        $this->assertThrottled($response, 300);
        $response->assertJsonStructure(['error']);
        $this->customerLogin(self::EMAIL, self::IP, self::PASSWORD)->assertRedirect('/en/shop');

        $this->travel(301)->seconds();
        $this->postJson('/api/login', ['email' => self::EMAIL, 'password' => 'incorrect-password'])
            ->assertUnauthorized();
    }

    public function test_recovery_limit_preserves_broker_cooldown_and_hides_account_existence_in_responses(): void
    {
        $user = $this->prepareAccounts();
        $this->freezeTime();
        Notification::fake();

        $unknown = $this->requestReset('unknown@example.test');
        $unknown->assertRedirect('/en/forgot-password')->assertSessionHas('status', __('passwords.sent'));
        Notification::assertNothingSent();
        $this->assertDatabaseCount('password_resets', 0);

        for ($attempt = 0; $attempt < 3; $attempt++) {
            $this->requestReset(self::EMAIL)->assertRedirect('/en/forgot-password')
                ->assertSessionHas('status', __('passwords.sent'))->assertSessionHasNoErrors();
        }
        $this->assertThrottled($this->requestReset(self::EMAIL), 900);
        Notification::assertSentToTimes($user, ResetPassword::class, 1);

        $this->locale = 'ar';
        $this->refreshApplication();
        $this->prepareAccounts();
        Notification::fake();
        $this->assertThrottled($this->requestReset(strtoupper(self::EMAIL)), 900);
        Notification::assertNothingSent();

        $this->travel(901)->seconds();
        $this->requestReset(self::EMAIL)->assertRedirect('/ar/forgot-password');
    }

    private function assertThrottled(TestResponse $response, int $seconds): void
    {
        $response->assertStatus(429)->assertHeader('Retry-After', (string) $seconds);
    }

    private function customerLogin(string $email = self::EMAIL, string $ip = self::IP, string $password = 'incorrect-password'): TestResponse
    {
        return $this->withServerVariables(['REMOTE_ADDR' => $ip])
            ->postJson('/'.$this->locale.'/login', compact('email', 'password'));
    }

    private function requestReset(string $email): TestResponse
    {
        $path = '/'.$this->locale.'/forgot-password';

        return $this->from($path)->post($path, ['email' => $email]);
    }

    private function prepareAccounts(): User
    {
        DB::statement('CREATE TABLE users (id INTEGER PRIMARY KEY, name TEXT, email TEXT UNIQUE, password TEXT, created_at TEXT, updated_at TEXT)');
        DB::statement('CREATE TABLE admins (id INTEGER PRIMARY KEY, name TEXT, email TEXT UNIQUE, password TEXT, created_at TEXT, updated_at TEXT)');
        DB::statement('CREATE TABLE password_resets (email TEXT, token TEXT, created_at TEXT)');
        $details = ['name' => 'Fixture', 'email' => self::EMAIL, 'password' => Hash::make(self::PASSWORD)];
        Admin::create($details);
        User::create(['email' => 'other@example.test'] + $details);

        return User::create($details);
    }
}
