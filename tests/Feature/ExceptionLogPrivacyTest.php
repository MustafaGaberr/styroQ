<?php

namespace Tests\Feature;

use App\Models\User;
use Closure;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Bootstrap\LoadConfiguration;
use Illuminate\Foundation\Bootstrap\SetRequestForConsole;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Monolog\Handler\StreamHandler;
use RuntimeException;
use Tests\TestCase;

class ExceptionLogPrivacyTest extends TestCase
{
    private const SENSITIVE_INPUT = [
        'email' => 'fixture-customer@example.test',
        'password' => 'fixture-sensitive-password',
        'password_confirmation' => 'fixture-sensitive-confirmation',
        'token' => 'fixture-sensitive-reset',
        'client_secret' => 'fixture-sensitive-api-secret',
        'address_1' => 'fixture-sensitive-address',
        'paymentId' => 'fixture-sensitive-payment',
        'nested' => ['card' => 'fixture-sensitive-card'],
    ];

    private string $locale = 'en';
    private array $streams = [];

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
                'cache.limiter' => 'array',
                'mail.default' => 'array',
                'debugbar.enabled' => false,
                'logging.default' => 'stack',
                'logging.channels.stack.channels' => ['single'],
            ]);

            foreach (['json', 'single'] as $channel) {
                $this->streams[$channel] = fopen('php://memory', 'w+');
                $app['config']->set('logging.channels.'.$channel, [
                    'driver' => 'monolog',
                    'handler' => StreamHandler::class,
                    'with' => ['stream' => $this->streams[$channel]],
                ]);
            }
        });
        $app->afterBootstrapping(SetRequestForConsole::class, function ($app) {
            $app->instance('request', Request::create('http://localhost/'.$this->locale));
        });
        $app->make(Kernel::class)->bootstrap();

        return $app;
    }

    /**
     * @dataProvider requestPaths
     */
    public function test_exception_logs_exclude_sensitive_values_from_real_routes(
        string $locale,
        string $method,
        string $path,
        ?string $routeName,
        string $action,
    ): void {
        if ($locale !== $this->locale) {
            $this->locale = $locale;
            $this->refreshApplication();
        }

        $route = Route::getRoutes()->match(Request::create($path, $method));
        $route->middleware(ExceptionLogFixtureMiddleware::class);
        if ($path === '/'.$locale.'/checkout') {
            $this->actingAs(new User(['id' => 27]), 'web');
        }

        Log::shareContext(['private_context' => 'fixture-sensitive-ambient']);
        $this->withCredentials()->withUnencryptedCookie('fixture_session', 'fixture-sensitive-cookie')
            ->json($method, $path.'?probe=fixture-sensitive-query', self::SENSITIVE_INPUT, [
                'Authorization' => 'Bearer fixture-sensitive-bearer',
                'X-Request-Id' => 'fixture-sensitive-header-id',
            ])->assertStatus(500)->assertExactJson(['message' => 'Server Error']);

        $events = [];
        foreach (['json', 'single'] as $channel) {
            $output = $this->logOutput($channel);
            $this->assertStringNotContainsString('fixture-sensitive-', $output, $channel.' log leaked synthetic data.');
            $this->assertStringNotContainsString('fixture-customer@example.test', $output);
            $this->assertStringContainsString(ExceptionLogFixture::class, str_replace('\\\\', '\\', $output));
            $this->assertStringContainsString('"http_method":"'.$method.'"', $output);
            $this->assertStringContainsString($action, $output);
            if ($routeName !== null) {
                $this->assertStringContainsString('"route_name":"'.$routeName.'"', $output);
            }

            $this->assertSame(1, preg_match('/"event_id":"([0-9a-f-]{36})"/', $output, $matches));
            $events[] = $matches[1];
        }

        $this->assertSame($events[0], $events[1]);
    }

    public static function requestPaths(): iterable
    {
        foreach (['en', 'ar'] as $locale) {
            yield "$locale customer login" => [$locale, 'POST', "/$locale/login", 'web.login', 'AuthController@login'];
            yield "$locale registration" => [$locale, 'POST', "/$locale/register", 'web.register', 'AuthController@register'];
            yield "$locale recovery" => [$locale, 'POST', "/$locale/forgot-password", 'web.password.email', 'ForgotPasswordController@sendResetLink'];
            yield "$locale reset link" => [$locale, 'GET', "/$locale/reset-password/fixture-sensitive-path", 'web.password.reset', 'ResetPasswordController@showResetForm'];
            yield "$locale checkout" => [$locale, 'POST', "/$locale/checkout", 'web.invoice.url', 'MyFatoorahController@checkout'];
        }

        yield 'admin login' => ['en', 'POST', '/api/login', null, 'AuthController@login'];
    }

    public function test_validation_response_is_unchanged_and_only_safe_json_is_logged(): void
    {
        $this->postJson('/en/register', ['email' => 'fixture-sensitive-invalid-email'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email', 'name', 'password']);

        $custom = $this->logOutput('json');
        $this->assertStringContainsString('ValidationException', $custom);
        $this->assertStringContainsString('web.register', $custom);
        $this->assertStringNotContainsString('fixture-sensitive-', $custom);
        $this->assertSame('', $this->logOutput('single'));
    }

    public function test_programmatic_reporting_does_not_run_an_exception_supplied_reporter(): void
    {
        report(new SelfReportingExceptionLogFixture('fixture-sensitive-self-message'));

        foreach (['json', 'single'] as $channel) {
            $output = $this->logOutput($channel);
            $this->assertStringContainsString('SelfReportingExceptionLogFixture', $output);
            $this->assertStringNotContainsString('fixture-sensitive-', $output);
        }
    }

    private function logOutput(string $channel): string
    {
        rewind($this->streams[$channel]);

        return stream_get_contents($this->streams[$channel]);
    }
}

class ExceptionLogFixtureMiddleware
{
    public function handle(Request $request, Closure $next): never
    {
        throw new ExceptionLogFixture(
            'fixture-sensitive-exception-message',
            previous: new RuntimeException('fixture-sensitive-previous-exception'),
        );
    }
}

class ExceptionLogFixture extends RuntimeException
{
    public function context(): array
    {
        return ['credential' => 'fixture-sensitive-exception-context'];
    }
}

class SelfReportingExceptionLogFixture extends RuntimeException
{
    public function report(): void
    {
        Log::error('fixture-sensitive-self-report');
    }
}
