<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use App\Models\User;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Bootstrap\LoadConfiguration;
use Illuminate\Foundation\Bootstrap\SetRequestForConsole;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Testing\TestResponse;
use Laravel\Socialite\Contracts\Provider;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\GoogleProvider;
use Laravel\Socialite\Two\InvalidStateException;
use Laravel\Socialite\Two\User as GoogleUser;
use Mockery;
use Tests\TestCase;

class GoogleAccountLinkingTest extends TestCase
{
    private const EMAIL = 'customer.fixture@gmail.com';
    private const SUBJECT = '123456789012345678901';
    private const PASSWORD = 'fixture-password';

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
                'mail.default' => 'array',
                'debugbar.enabled' => false,
            ]);
        });
        $app->afterBootstrapping(SetRequestForConsole::class, function ($app) {
            $app->instance('request', Request::create('http://localhost/en'));
        });
        $app->make(Kernel::class)->bootstrap();

        return $app;
    }

    protected function setUp(): void
    {
        parent::setUp();

        // The recovered MySQL schema has a unique email but no unique Google ID.
        DB::statement('CREATE TABLE users (id INTEGER PRIMARY KEY, name TEXT NOT NULL, email TEXT NOT NULL COLLATE NOCASE UNIQUE, password TEXT, google_id TEXT, created_at TEXT, updated_at TEXT)');
    }

    #[DataProvider('linkedEmailClaims')]
    public function test_linked_subject_signs_in_without_rewriting_profile(?string $email, array $claims): void
    {
        $user = $this->customer(['google_id' => self::SUBJECT]);
        $this->customer(['email' => 'different@gmail.com']);

        $this->googleCallback(self::SUBJECT, $email, $claims)->assertRedirect('/en/shop');
        $this->assertAuthenticatedAs($user, 'web');
        $this->assertEquals($user->getAttributes(), $user->fresh()->getAttributes());
        $this->assertDatabaseCount('users', 2);
    }

    public static function linkedEmailClaims(): array
    {
        return [
            'missing email' => [null, []],
            'unverified other email' => ['different@gmail.com', ['email_verified' => false]],
            'verified other email' => ['different@gmail.com', ['email_verified' => true]],
        ];
    }

    public function test_verified_google_email_can_link_after_local_password_login(): void
    {
        $user = $this->customer();
        $this->post('/en/login', ['email' => self::EMAIL, 'password' => self::PASSWORD])
            ->assertRedirect('/en/shop');

        $this->googleCallback(self::SUBJECT, strtoupper(self::EMAIL), ['email_verified' => true])
            ->assertRedirect('/en/shop');

        $this->assertAuthenticatedAs($user, 'web');
        $this->assertDatabaseHas('users', ['id' => $user->id, 'google_id' => self::SUBJECT, 'email' => self::EMAIL, 'name' => 'Original name']);
        $this->assertSame($user->password, $user->fresh()->password);
        $this->assertDatabaseCount('users', 1);
    }

    public function test_guest_cannot_link_to_an_existing_password_account_even_with_verified_email(): void
    {
        $user = $this->customer();
        $this->withSession(['url.intended_receipt' => 'http://localhost/en/th/orders/37']);

        $this->googleCallback(self::SUBJECT, self::EMAIL, ['email_verified' => true])
            ->assertRedirect('/en/login')->assertSessionHasErrors('email')
            ->assertSessionHas('url.intended_receipt', 'http://localhost/en/th/orders/37');

        $this->assertGuest('web');
        $this->assertNull($user->fresh()->google_id);
        $this->assertDatabaseCount('users', 1);
    }

    #[DataProvider('unverifiedEmails')]
    public function test_unverified_or_missing_email_cannot_link_even_with_a_local_session(?string $email, array $claims): void
    {
        $user = $this->customer();
        $this->actingAs($user, 'web');

        $this->googleCallback(self::SUBJECT, $email, $claims)
            ->assertRedirect('/en/login')->assertSessionHasErrors('email');

        $this->assertNull($user->fresh()->google_id);
        $this->assertDatabaseCount('users', 1);
    }

    public static function unverifiedEmails(): array
    {
        return [
            'explicitly unverified' => [self::EMAIL, ['email_verified' => false]],
            'verification omitted' => [self::EMAIL, []],
            'truthy malformed claim' => [self::EMAIL, ['email_verified' => 'false']],
            'email omitted' => [null, ['email_verified' => true]],
        ];
    }
    public function test_a_different_google_identity_cannot_replace_an_existing_link(): void
    {
        $user = $this->customer(['google_id' => '987654321']);
        $this->actingAs($user, 'web');

        $this->googleCallback(self::SUBJECT, self::EMAIL, ['email_verified' => true])
            ->assertRedirect('/en/login')->assertSessionHasErrors('email');

        $this->assertSame('987654321', $user->fresh()->google_id);
        $this->assertDatabaseCount('users', 1);
    }

    public function test_a_different_local_customer_cannot_link_to_the_email_match(): void
    {
        $user = $this->customer();
        $other = $this->customer(['email' => 'other@gmail.com']);
        $this->actingAs($other, 'web');

        $this->googleCallback(self::SUBJECT, self::EMAIL, ['email_verified' => true])
            ->assertRedirect('/en/login')->assertSessionHasErrors('email');

        $this->assertAuthenticatedAs($other, 'web');
        $this->assertNull($user->fresh()->google_id);
        $this->assertDatabaseCount('users', 2);
    }

    public function test_duplicate_stored_subject_fails_closed(): void
    {
        $this->customer(['google_id' => self::SUBJECT]);
        $this->customer(['email' => 'different@gmail.com', 'google_id' => self::SUBJECT]);

        $this->googleCallback(self::SUBJECT, self::EMAIL, ['email_verified' => true])
            ->assertRedirect('/en/login')->assertSessionHasErrors('email');
        $this->assertGuest('web');
        $this->assertDatabaseCount('users', 2);
    }

    public function test_missing_subject_fails_even_with_verified_email(): void
    {
        $this->customer();

        $this->googleCallback(null, self::EMAIL, ['email_verified' => true])
            ->assertRedirect('/en/login')->assertSessionHasErrors('email');
        $this->assertGuest('web');
        $this->assertDatabaseCount('users', 1);
    }

    public function test_invalid_oauth_state_fails_without_authentication(): void
    {
        $driver = Mockery::mock(Provider::class);
        $driver->shouldReceive('user')->once()->andThrow(new InvalidStateException());
        Socialite::shouldReceive('driver')->once()->with('google')->andReturn($driver);

        $this->get('/auth/google/callback')->assertRedirect('/en/login')->assertSessionHasErrors('email');
        $this->assertGuest('web');
        $this->assertDatabaseCount('users', 0);
    }

    #[DataProvider('authoritativeEmails')]
    public function test_new_google_customer_can_register(string $email, array $claims): void
    {
        $this->googleCallback(self::SUBJECT, $email, $claims)->assertRedirect('/en/shop');

        $this->assertDatabaseCount('users', 1);
        $user = User::where('email', $email)->firstOrFail();
        $this->assertSame(self::SUBJECT, $user->google_id);
        $this->assertAuthenticatedAs($user, 'web');
    }

    public static function authoritativeEmails(): array
    {
        return [
            'Gmail' => [self::EMAIL, ['email_verified' => true]],
            'Workspace' => ['customer@workspace.example', ['email_verified' => true, 'hd' => 'workspace.example']],
        ];
    }

    public function test_google_cannot_register_a_non_hosted_email_based_only_on_historical_verification(): void
    {
        $this->googleCallback(self::SUBJECT, 'customer@external.example', ['email_verified' => true])
            ->assertRedirect('/en/login')->assertSessionHasErrors('email');

        $this->assertGuest('web');
        $this->assertDatabaseCount('users', 0);
    }

    public function test_socialite_reads_verification_from_google_userinfo(): void
    {
        $google = new MockHandler([
            new Response(200, [], '{"access_token":"fixture-token","scope":"openid profile email"}'),
            new Response(200, [], json_encode([
                'sub' => self::SUBJECT,
                'email' => self::EMAIL,
                'email_verified' => true,
            ], JSON_THROW_ON_ERROR)),
        ]);
        $http = new Client(['handler' => HandlerStack::create($google)]);
        Socialite::shouldReceive('driver')->once()->with('google')->andReturnUsing(
            fn () => (new GoogleProvider($this->app['request'], 'fixture-client', 'fixture-secret', '/auth/google/callback'))
                ->setHttpClient($http)
        );

        $this->withSession(['state' => 'fixture-state'])
            ->get('/auth/google/callback?state=fixture-state&code=fixture-code')
            ->assertRedirect('/en/shop');

        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseHas('users', ['google_id' => self::SUBJECT, 'email' => self::EMAIL, 'name' => self::EMAIL]);
        $this->assertAuthenticated('web');
    }


    public function test_only_google_can_use_the_social_routes(): void
    {
        $this->getJson('/auth/github')->assertNotFound();
        $this->getJson('/auth/github/callback')->assertNotFound();
    }

    private function customer(array $attributes = []): User
    {
        return User::create($attributes + [
            'email' => self::EMAIL,
            'name' => 'Original name',
            'password' => Hash::make(self::PASSWORD),
        ]);
    }

    private function googleCallback(?string $subject, ?string $email, array $claims): TestResponse
    {
        $identity = (new GoogleUser())->setRaw($claims + ['sub' => $subject, 'email' => $email])->map([
            'id' => $subject,
            'email' => $email,
            'name' => 'Google profile name',
        ]);
        $driver = Mockery::mock(Provider::class);
        $driver->shouldReceive('user')->once()->andReturn($identity);
        Socialite::shouldReceive('driver')->once()->with('google')->andReturn($driver);

        return $this->get('/auth/google/callback');
    }
}
