<?php

namespace Tests\Feature;

use App\Auth\AdminTokenGuard;
use App\Models\Admin;
use App\Models\User;
use Illuminate\Auth\SessionGuard;
use Illuminate\Auth\TokenGuard as FrameworkTokenGuard;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Bootstrap\LoadConfiguration;
use Illuminate\Foundation\Bootstrap\SetRequestForConsole;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Testing\TestResponse;
use Laravel\Passport\Bridge\ClientRepository as OAuthClients;
use Laravel\Passport\Client;
use Laravel\Passport\ClientRepository;
use Monolog\Handler\NullHandler;
use Tests\TestCase;

class AdminPassportIsolationTest extends TestCase
{
    private const PASSWORD = 'fixture-password';
    private const ADMIN_EMAIL = 'fixture-admin@example.test';
    private const CUSTOMER_EMAIL = 'fixture-customer@example.test';

    private static ?array $keys = null;
    private Admin $admin;
    private User $customer;
    private Client $adminClient;
    private Client $customerClient;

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
                'hashing.bcrypt.rounds' => 4,
                'logging.default' => 'null',
                'logging.channels.json' => ['driver' => 'monolog', 'handler' => NullHandler::class],
                'passport.personal_access_client' => ['id' => null, 'secret' => null],
            ] + self::passportKeys());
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

        DB::statement('CREATE TABLE admins (id INTEGER PRIMARY KEY, name TEXT, email TEXT, password TEXT, created_at TEXT, updated_at TEXT)');
        DB::statement('CREATE TABLE users (id INTEGER PRIMARY KEY, name TEXT, email TEXT, password TEXT, created_at TEXT, updated_at TEXT)');
        DB::statement('CREATE TABLE oauth_clients (id INTEGER PRIMARY KEY, user_id INTEGER, name TEXT, secret TEXT, provider TEXT, redirect TEXT, personal_access_client INTEGER, password_client INTEGER, revoked INTEGER, created_at TEXT, updated_at TEXT)');
        DB::statement('CREATE TABLE oauth_personal_access_clients (id INTEGER PRIMARY KEY, client_id INTEGER, created_at TEXT, updated_at TEXT)');
        DB::statement('CREATE TABLE oauth_access_tokens (id TEXT PRIMARY KEY, user_id INTEGER, client_id INTEGER, name TEXT, scopes TEXT, revoked INTEGER, created_at TEXT, updated_at TEXT, expires_at TEXT)');
        DB::statement('CREATE TABLE shop_orders (id INTEGER PRIMARY KEY, created_at TEXT)');

        $this->admin = Admin::create([
            'id' => 7, 'name' => 'Fixture Admin', 'email' => self::ADMIN_EMAIL,
            'password' => Hash::make(self::PASSWORD),
        ]);
        $this->customer = User::create([
            'id' => 7, 'name' => 'Fixture Customer', 'email' => self::CUSTOMER_EMAIL,
            'password' => Hash::make(self::PASSWORD),
        ]);

        $clients = $this->app->make(ClientRepository::class);
        $this->adminClient = $clients->createPersonalAccessGrantClient('Admin fixture', 'admins');
        $this->customerClient = $clients->createPersonalAccessGrantClient('Customer fixture', 'users');
        config([
            'auth.guards.api.client_id' => (string) $this->adminClient->id,
            'auth.guards.api.client_secret' => $this->adminClient->plainSecret,
        ]);
    }

    public function test_http_authentication_resolves_session_and_admin_passport_guards(): void
    {
        $this->assertSame('web', Auth::getDefaultDriver());
        $this->assertInstanceOf(SessionGuard::class, Auth::guard());
        $this->assertInstanceOf(AdminTokenGuard::class, Auth::guard('api'));

        foreach (array_keys(config('auth.guards')) as $guard) {
            $this->assertNotInstanceOf(FrameworkTokenGuard::class, Auth::guard($guard), $guard);
        }

        $this->getJson('/api/user')->assertUnauthorized();
        $this->getJson('/api/export-messages')->assertUnauthorized();
    }

    public function test_admin_login_uses_the_dedicated_client_and_logout_invalidates_only_that_token(): void
    {
        $first = $this->issueAdminToken();
        $this->assertDatabaseHas('oauth_access_tokens', ['client_id' => $this->adminClient->id, 'user_id' => 7]);
        $second = $this->issueAdminToken();

        $this->adminRequest('GET', '/api/user', $first)
            ->assertOk()->assertJsonPath('success.user.email', self::ADMIN_EMAIL);
        $this->adminRequest('GET', '/api/orders', $first)->assertOk();
        $this->adminRequest('POST', '/api/logout', $first)
            ->assertOk()->assertJsonPath('success', 'done');

        $this->adminRequest('GET', '/api/user', $first)->assertUnauthorized();
        $this->adminRequest('GET', '/api/user', $second)->assertOk();
    }

    public function test_customer_credentials_cannot_create_an_admin_token(): void
    {
        $this->postJson('/api/login', ['email' => self::CUSTOMER_EMAIL, 'password' => self::PASSWORD])
            ->assertUnauthorized();
        $this->assertDatabaseCount('oauth_access_tokens', 0);
    }

    public function test_customer_personal_token_uses_the_customer_client_despite_request_parameters(): void
    {
        $token = $this->actingAs($this->customer, 'web')
            ->postJson('/oauth/personal-access-tokens', [
                'name' => 'Customer fixture token',
                'client_id' => $this->adminClient->id,
            ])
            ->assertSuccessful()->json('accessToken');

        $this->assertIsString($token);
        $this->assertDatabaseHas('oauth_access_tokens', ['client_id' => $this->customerClient->id, 'user_id' => 7]);
        $this->assertDatabaseCount('oauth_access_tokens', 1);
        $this->adminRequest('GET', '/api/user', $token)->assertUnauthorized();
    }

    public function test_preexisting_admin_token_with_no_provider_is_rejected(): void
    {
        $legacy = $this->customer->createToken('Legacy token for the same numeric identity');
        $this->customerClient->forceFill(['provider' => null])->save();

        $this->adminRequest('GET', '/api/user', $legacy->accessToken)->assertUnauthorized();
    }

    public function test_public_oauth_server_cannot_resolve_the_reserved_client(): void
    {
        $clients = $this->app->make(OAuthClients::class);

        $adminId = (string) $this->adminClient->id;
        $this->assertNull($clients->getClientEntity($adminId));
        $this->assertNull($clients->getClientEntity('0'.$adminId));
        $this->assertFalse($clients->validateClient($adminId, $this->adminClient->plainSecret, 'personal_access'));
        $this->assertFalse($clients->validateClient('0'.$adminId, $this->adminClient->plainSecret, 'client_credentials'));
        $this->assertNotNull($clients->getClientEntity((string) $this->customerClient->id));
    }

    public function test_hashed_admin_client_requires_its_own_configured_secret(): void
    {
        $client = $this->app->make(ClientRepository::class)
            ->createPersonalAccessGrantClient('Hashed admin fixture', 'admins');
        config([
            'auth.guards.api.client_id' => (string) $client->id,
            'auth.guards.api.client_secret' => null,
        ]);

        $this->postJson('/api/login', ['email' => self::ADMIN_EMAIL, 'password' => self::PASSWORD])
            ->assertStatus(503);
        $this->assertDatabaseCount('oauth_access_tokens', 0);

        config(['auth.guards.api.client_secret' => $client->plainSecret]);
        $this->adminRequest('GET', '/api/user', $this->issueAdminToken())->assertOk();
    }

    public function test_existing_passport_client_ids_and_legacy_secrets_keep_working(): void
    {
        $adminSecret = str_repeat('A', 40);
        $customerSecret = str_repeat('B', 40);
        DB::table('oauth_clients')->where('id', $this->adminClient->id)->update(['secret' => $adminSecret]);
        DB::table('oauth_clients')->where('id', $this->customerClient->id)->update(['secret' => $customerSecret]);

        config(['auth.guards.api.client_secret' => null]);
        $this->adminRequest('GET', '/api/user', $this->issueAdminToken())->assertOk();
        $this->assertDatabaseHas('oauth_access_tokens', ['client_id' => $this->adminClient->id]);

        $clients = $this->app->make(OAuthClients::class);
        $this->assertTrue($clients->validateClient((string) $this->customerClient->id, $customerSecret, 'client_credentials'));
        $this->assertFalse($clients->validateClient((string) $this->customerClient->id, $adminSecret, 'client_credentials'));
        $this->assertFalse($clients->validateClient((string) $this->adminClient->id, $adminSecret, 'client_credentials'));
    }

    public function test_an_admin_can_sign_in_when_their_id_matches_the_reserved_client(): void
    {
        DB::table('admins')->where('id', $this->admin->id)->update(['id' => $this->adminClient->id]);

        $this->adminRequest('GET', '/api/user', $this->issueAdminToken())
            ->assertOk()->assertJsonPath('success.user.email', self::ADMIN_EMAIL);
    }

    public function test_missing_or_misbound_admin_client_fails_closed(): void
    {
        $token = $this->issueAdminToken();
        config(['auth.guards.api.client_id' => null]);
        $this->adminRequest('GET', '/api/user', $token)->assertUnauthorized();
        $this->postJson('/api/login', ['email' => self::ADMIN_EMAIL, 'password' => self::PASSWORD])
            ->assertStatus(503);

        config(['auth.guards.api.client_id' => (string) $this->customerClient->id]);
        $this->postJson('/api/login', ['email' => self::ADMIN_EMAIL, 'password' => self::PASSWORD])
            ->assertStatus(503);
    }

    public function test_customer_cannot_list_or_revoke_tokens_belonging_to_other_providers(): void
    {
        $this->issueAdminToken();
        $adminTokenId = DB::table('oauth_access_tokens')->where('client_id', $this->adminClient->id)->value('id');
        $customerToken = $this->customer->createToken('Customer fixture token')->token;

        $this->actingAs($this->customer, 'web')
            ->getJson('/oauth/personal-access-tokens')
            ->assertOk()->assertJsonCount(1)->assertJsonPath('0.id', $customerToken->id);
        $this->getJson('/oauth/tokens')->assertOk()->assertJsonCount(0);
        $this->deleteJson('/oauth/personal-access-tokens/'.$adminTokenId)->assertNotFound();
        $this->deleteJson('/oauth/tokens/'.$adminTokenId)->assertNotFound();
        $this->assertDatabaseHas('oauth_access_tokens', ['id' => $adminTokenId, 'revoked' => false]);

        $this->deleteJson('/oauth/personal-access-tokens/'.$customerToken->id)->assertNoContent();
        $this->assertDatabaseHas('oauth_access_tokens', ['id' => $customerToken->id, 'revoked' => true]);
    }

    public function test_revoked_and_expired_admin_tokens_are_rejected(): void
    {
        $token = $this->issueAdminToken();
        DB::table('oauth_access_tokens')->update(['revoked' => true]);
        $this->adminRequest('GET', '/api/user', $token)->assertUnauthorized();

        $expired = $this->issueAdminToken();
        DB::table('oauth_access_tokens')->where('revoked', false)->update([
            'created_at' => now()->subHours(9),
        ]);
        $this->adminRequest('GET', '/api/user', $expired)->assertUnauthorized();

    }

    private function issueAdminToken(): string
    {
        return $this->postJson('/api/login', ['email' => self::ADMIN_EMAIL, 'password' => self::PASSWORD])
            ->assertOk()->assertJsonPath('success.user.email', self::ADMIN_EMAIL)->json('success.token');
    }

    private function adminRequest(string $method, string $path, string $token): TestResponse
    {
        Auth::forgetGuards();
        Auth::shouldUse('web');

        return $this->json($method, $path, [], ['Authorization' => 'Bearer '.$token]);
    }

    private static function passportKeys(): array
    {
        if (self::$keys === null) {
            $configFile = tempnam(sys_get_temp_dir(), 'styroq-openssl-');
            if ($configFile === false) {
                throw new \RuntimeException('Could not create an isolated OpenSSL config.');
            }

            try {
                file_put_contents($configFile, "[ req ]\ndistinguished_name = dn\n[ dn ]\n");
                $options = ['config' => $configFile, 'private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA];
                $key = openssl_pkey_new($options);
                if (!$key || !openssl_pkey_export($key, $privateKey, null, $options)) {
                    throw new \RuntimeException('Could not generate isolated Passport keys.');
                }
                self::$keys = [
                    'passport.private_key' => $privateKey,
                    'passport.public_key' => openssl_pkey_get_details($key)['key'],
                ];
            } finally {
                unlink($configFile);
            }
        }

        return self::$keys;
    }
}
