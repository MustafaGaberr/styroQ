<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Bootstrap\LoadConfiguration;
use Illuminate\Foundation\Bootstrap\SetRequestForConsole;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Monolog\Handler\NullHandler;
use Tests\TestCase;

class AccountEmailValidationTest extends TestCase
{
    private const EMAIL = 'account-fixture@example.test';
    private const PASSWORD = 'original-fixture-password';
    private const NEW_PASSWORD = 'replacement-fixture-password';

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
                'hashing.bcrypt.rounds' => 4,
                'logging.default' => 'null',
                'logging.channels.json' => ['driver' => 'monolog', 'handler' => NullHandler::class],
                'mail.default' => 'array',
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

    #[DataProvider('malformedEmails')]
    public function test_malformed_emails_are_rejected_before_account_actions(
        string $locale,
        string $flow,
        string $email,
    ): void {
        // Match the trimmed input or a legacy account that already contains the interior line break.
        $user = $this->prepareAccount($locale, $flow === 'register' ? null : trim($email));
        $token = $flow === 'reset-password' ? Password::broker()->createToken($user) : '';
        $accountsBefore = DB::table('users')->get()->toArray();
        $tokensBefore = DB::table('password_resets')->get()->toArray();

        DB::enableQueryLog();
        $response = $this->postJson('/'.$locale.'/'.$flow, $this->payload($flow, $email, $token));
        $queries = DB::getQueryLog();
        DB::disableQueryLog();
        $accountQueries = array_filter($queries, fn ($query) => preg_match(
            '/\b(?:users|password_resets)\b/',
            $query['query'],
        ));

        $this->assertSame([
            'status' => 422,
            'accountQueries' => 0,
            'accountCount' => count($accountsBefore),
            'authenticated' => false,
            'tokenCount' => count($tokensBefore),
            'notifications' => 0,
            'passwordChanged' => false,
        ], [
            'status' => $response->getStatusCode(),
            'accountQueries' => count($accountQueries),
            'accountCount' => DB::table('users')->count(),
            'authenticated' => auth('web')->check(),
            'tokenCount' => DB::table('password_resets')->count(),
            'notifications' => $user === null ? 0 : Notification::sent($user, ResetPassword::class)->count(),
            'passwordChanged' => $user !== null && $user->fresh()->password !== $user->password,
        ]);
        $response->assertJsonValidationErrors('email');
        $this->assertEquals($accountsBefore, DB::table('users')->get()->toArray());
        $this->assertEquals($tokensBefore, DB::table('password_resets')->get()->toArray());
        Notification::assertNothingSent();
    }

    #[DataProvider('accountFlows')]
    public function test_valid_account_email_behavior_is_preserved(string $locale, string $flow): void
    {
        $user = $this->prepareAccount($locale, $flow === 'register' ? null : self::EMAIL);
        $token = $flow === 'reset-password' ? Password::broker()->createToken($user) : '';
        $path = '/'.$locale.'/'.$flow;
        $response = $this->from($path)->post($path, $this->payload($flow, ' '.self::EMAIL.' ', $token));

        if ($flow === 'register') {
            $response->assertRedirect('/'.$locale.'/shop');
            $this->assertDatabaseHas('users', ['email' => self::EMAIL]);
            $this->assertAuthenticatedAs(User::where('email', self::EMAIL)->sole(), 'web');
        } elseif ($flow === 'login') {
            $response->assertRedirect('/'.$locale.'/shop');
            $this->assertAuthenticatedAs($user, 'web');
        } elseif ($flow === 'forgot-password') {
            $response->assertRedirect($path)->assertSessionHas('status', __('passwords.sent'));
            $this->assertDatabaseCount('password_resets', 1);
            Notification::assertSentTo($user, ResetPassword::class, function ($notification) use ($user) {
                return Password::broker()->tokenExists($user, $notification->token);
            });
        } else {
            $response->assertRedirect('/'.$locale.'/login')->assertSessionHas('status', __('passwords.reset'));
            $this->assertTrue(Hash::check(self::NEW_PASSWORD, $user->fresh()->password));
            $this->assertDatabaseCount('password_resets', 0);
            $this->assertGuest('web');
        }

        if ($flow !== 'forgot-password') {
            Notification::assertNothingSent();
        }
    }

    public static function accountFlows(): iterable
    {
        foreach (['en', 'ar'] as $locale) {
            foreach (['register', 'login', 'forgot-password', 'reset-password'] as $flow) {
                yield "$locale $flow" => [$locale, $flow];
            }
        }
    }

    public static function malformedEmails(): iterable
    {
        foreach (self::accountFlows() as $name => [$locale, $flow]) {
            foreach ([
                'CR' => "\"test\r name\"@example.test",
                'LF' => "\"test\n name\"@example.test",
                'CRLF' => self::EMAIL."\r\n",
                'folded newline' => "\"test\r\n name\"@example.test",
                'header-shaped' => "\"test\r\n X-Account-Fixture: marker\"@example.test",
                'leading CR' => "\r".self::EMAIL,
                'trailing LF' => self::EMAIL."\n",
            ] as $case => $email) {
                yield "$name $case" => [$locale, $flow, $email];
            }
        }
    }

    private function prepareAccount(string $locale, ?string $email): ?User
    {
        if ($locale !== $this->locale) {
            $this->locale = $locale;
            $this->refreshApplication();
        }

        DB::statement('CREATE TABLE users (id INTEGER PRIMARY KEY, name TEXT, email TEXT UNIQUE, password TEXT, remember_token TEXT, created_at TEXT, updated_at TEXT)');
        DB::statement('CREATE TABLE password_resets (email TEXT, token TEXT, created_at TEXT)');
        Notification::fake();

        return $email === null ? null : User::create([
            'name' => 'Fixture Customer',
            'email' => $email,
            'password' => Hash::make(self::PASSWORD),
        ]);
    }

    private function payload(string $flow, string $email, string $token): array
    {
        $password = $flow === 'reset-password' ? self::NEW_PASSWORD : self::PASSWORD;

        return [
            'email' => $email,
            'name' => 'Fixture Customer',
            'password' => $password,
            'password_confirmation' => $password,
            'token' => $token,
        ];
    }
}
