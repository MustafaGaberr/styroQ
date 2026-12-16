<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use App\Models\User;
use Closure;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Bootstrap\LoadConfiguration;
use Illuminate\Foundation\Bootstrap\SetRequestForConsole;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Mockery;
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
                'logging.exception_locations' => true,
                'myfatoorah.api_key' => 'fixture-sensitive-gateway-key',
                'myfatoorah.webhook_secret_key' => 'fixture-sensitive-webhook-key',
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

    #[DataProvider('requestPaths')]
    public function test_exception_logs_exclude_sensitive_values_from_real_routes(
        string $locale,
        string $method,
        string $path,
        ?string $routeName,
        string $action,
        string $operation,
    ): void {
        if ($locale !== $this->locale) {
            $this->locale = $locale;
            $this->refreshApplication();
        }

        $route = Route::getRoutes()->match(Request::create($path, $method));
        $route->middleware(ExceptionLogFixtureMiddleware::class);
        if ($path === '/'.$locale.'/checkout' || $routeName === 'myfatoorah') {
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
            $this->assertStringContainsString('"operation":"'.$operation.'"', $output);
            $this->assertStringContainsString('"failure_category":"unexpected"', $output);
            $this->assertStringNotContainsString(str_replace(DIRECTORY_SEPARATOR, '/', base_path()), $output);
            $this->assertStringNotContainsString(base_path(), $output);
            $this->assertStringNotContainsString('vendor/', $output);
            $this->assertStringNotContainsString('ExceptionLogPrivacyTest.php', $output);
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
            yield "$locale customer login" => [$locale, 'POST', "/$locale/login", 'web.login', 'AuthController@login', 'customer_login'];
            yield "$locale registration" => [$locale, 'POST', "/$locale/register", 'web.register', 'AuthController@register', 'customer_registration'];
            yield "$locale recovery" => [$locale, 'POST', "/$locale/forgot-password", 'web.password.email', 'ForgotPasswordController@sendResetLink', 'password_recovery'];
            yield "$locale reset link" => [$locale, 'GET', "/$locale/reset-password/fixture-sensitive-path", 'web.password.reset', 'ResetPasswordController@showResetForm', 'password_reset'];
            yield "$locale checkout" => [$locale, 'POST', "/$locale/checkout", 'web.invoice.url', 'MyFatoorahController@checkout', 'checkout'];
        }

        yield 'admin login' => ['en', 'POST', '/api/login', null, 'AuthController@login', 'admin_login'];
        yield 'payment initiation' => ['en', 'GET', '/myfatoorah', 'myfatoorah', 'MyFatoorahController@index', 'payment_initiation'];
        yield 'payment webhook' => ['en', 'POST', '/myfatoorah/webhook', 'myfatoorah.webhook', 'MyFatoorahController@webhook', 'payment_webhook'];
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

    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function test_handled_payment_failure_logs_a_safe_application_call_site(): void
    {
        $gateway = Mockery::mock('overload:MyFatoorah\Library\API\Payment\MyFatoorahPaymentStatus');
        $gateway->shouldReceive('getPaymentStatus')
            ->with('fixture-sensitive-payment-id', 'PaymentId')
            ->andReturnUsing(function (string $paymentId) {
                $failure = new ExceptionLogFixture('fixture-sensitive-gateway-response '.$paymentId);
                $this->assertSame($paymentId, $failure->getTrace()[0]['args'][0] ?? null);

                throw $failure;
            });

        $ignoreArgs = ini_set('zend.exception_ignore_args', '0');
        try {
            $this->get('/myfatoorah/callback?paymentId=fixture-sensitive-payment-id')
                ->assertStatus(502)->assertExactJson([
                    'IsSuccess' => false,
                    'Message' => 'Payment status is unavailable.',
                ]);
        } finally {
            ini_set('zend.exception_ignore_args', $ignoreArgs);
        }

        $events = [];
        foreach (['json', 'single'] as $channel) {
            $output = $this->logOutput($channel);
            $this->assertStringNotContainsString('fixture-sensitive-', $output);
            $this->assertStringNotContainsString('vendor/', $output);
            $this->assertStringNotContainsString('ExceptionLogPrivacyTest.php', $output);
            $this->assertStringNotContainsString(str_replace(DIRECTORY_SEPARATOR, '/', base_path()), $output);
            $this->assertStringContainsString('"operation":"payment_callback"', $output);
            $this->assertMatchesRegularExpression('~"file":"app/Http/Controllers/MyFatoorahController\.php","line":[1-9]\d*~', $output);
            $this->assertSame(1, preg_match_all('/"event_id":"([0-9a-f-]{36})"/', $output, $matches));
            $events[] = $matches[1][0];
        }
        $this->assertSame($events[0], $events[1]);
    }

    public function test_source_locations_can_be_disabled_without_losing_event_metadata(): void
    {
        config(['logging.exception_locations' => false]);
        Route::getRoutes()->match(Request::create('/en/login', 'POST'))
            ->middleware(ExceptionLogFixtureMiddleware::class);

        $this->postJson('/en/login')->assertStatus(500);
        foreach (['json', 'single'] as $channel) {
            $output = $this->logOutput($channel);
            $this->assertStringContainsString('"operation":"customer_login"', $output);
            $this->assertStringContainsString('"event_id":', $output);
            $this->assertStringNotContainsString('"application_frames"', $output);
        }
    }

    public function test_repeated_reporting_of_the_same_exception_writes_once_per_destination(): void
    {
        $failure = new ExceptionLogFixture('fixture-sensitive-duplicate');
        report($failure);
        report($failure);

        foreach (['json', 'single'] as $channel) {
            $output = $this->logOutput($channel);
            $this->assertSame(1, substr_count($output, '"event_id":'));
            $this->assertStringNotContainsString('fixture-sensitive-', $output);
        }
    }

    public function test_json_default_channel_records_reportable_exceptions_once_at_error_level(): void
    {
        config(['logging.default' => 'json']);
        report(new ExceptionLogFixture('fixture-sensitive-shared-destination'));

        $output = $this->logOutput('json');
        $this->assertSame(1, substr_count($output, '"event_id":'));
        $this->assertStringContainsString('.ERROR: Application exception', $output);
        $this->assertStringNotContainsString('fixture-sensitive-', $output);
        $this->assertSame('', $this->logOutput('single'));
    }

    public function test_a_failed_log_destination_preserves_the_response_and_other_safe_diagnostics(): void
    {
        Log::channel('json')->getLogger()->pushProcessor(static function () {
            throw new RuntimeException('fixture-sensitive-log-failure');
        });
        Route::getRoutes()->match(Request::create('/en/login', 'POST'))
            ->middleware(ExceptionLogFixtureMiddleware::class);
        $path = tempnam(sys_get_temp_dir(), 'styroq-exception-test-');
        $previous = ini_set('error_log', $path);
        try {
            $this->postJson('/en/login')->assertStatus(500)->assertExactJson(['message' => 'Server Error']);
            $fallback = file_get_contents($path);
        } finally {
            ini_set('error_log', $previous);
            unlink($path);
        }

        $standard = $this->logOutput('single');
        $this->assertSame(1, preg_match('/"event_id":"([0-9a-f-]{36})"/', $standard, $matches));
        $this->assertStringContainsString('Application exception log destination failed. Event '.$matches[1], $fallback);
        $this->assertStringNotContainsString('fixture-sensitive-', $fallback.$standard);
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
