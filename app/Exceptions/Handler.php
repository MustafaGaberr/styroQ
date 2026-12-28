<?php

namespace App\Exceptions;

use App\Http\Controllers\API\Admin\AuthController as AdminAuthController;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use PDOException;
use Psr\Log\LogLevel;
use ReflectionClass;
use Throwable;
use WeakMap;

class Handler extends ExceptionHandler
{
    private ?WeakMap $reported = null;
    private bool $reporting = false;

    /**
    * A list of exception types with their corresponding custom log levels.
    *
    * @var array<class-string<\Throwable>, \Psr\Log\LogLevel::*>
    */
    protected $levels = [
        //
    ];
    
    /**
    * A list of the exception types that are not reported.
    *
    * @var array<int, class-string<\Throwable>>
    */
    protected $dontReport = [
        //
    ];
    
    /**
    * A list of the inputs that are never flashed to the session on validation exceptions.
    *
    * @var array<int, string>
    */
    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
        'token',
    ];
    
    public function render($request, Throwable $exception)
    {
        $response = parent::render($request, $exception);

        if ($request->routeIs('web.shop.showorder', 'web.shop.resume-payment', 'web.account.*')) {
            $response->headers->set('Cache-Control', 'private, no-store');
        }

        return $response;
    }

    public function report(Throwable $exception)
    {
        if ($this->reporting || isset($this->reported[$exception])) {
            return;
        }

        $this->reporting = true;

        try {
            $this->reported ??= new WeakMap();
            $this->reported[$exception] = true;
            $exception = $this->mapException($exception);
            $request = $this->container->bound('request') ? $this->container->make('request') : null;
            $route = $request?->route();
            $method = $request?->getRealMethod();
            $class = new ReflectionClass($exception);
            $routeName = $route?->getName();
            $action = $route?->getActionName();
            $metadata = array_filter([
                'exception_type' => $this->boundedLabel($class->isAnonymous() ? get_parent_class($exception) : $class->getName()),
                'http_method' => in_array($method, ['GET', 'HEAD', 'POST', 'PUT', 'PATCH', 'DELETE', 'OPTIONS', 'CONNECT', 'TRACE'], true)
                    ? $method : null,
                'route_name' => $this->boundedLabel($routeName),
                'route_action' => $this->boundedLabel($action),
                'event_id' => (string) Str::uuid(),
                'operation' => match ($routeName) {
                    'web.login' => 'customer_login',
                    'web.register' => 'customer_registration',
                    'web.password.email' => 'password_recovery',
                    'password.reset', 'password.update', 'web.password.reset', 'web.password.update' => 'password_reset',
                    'web.checkout', 'web.invoice.url', 'myfatoorah.cardView' => 'checkout',
                    'myfatoorah' => 'payment_initiation',
                    'myfatoorah.callback' => 'payment_callback',
                    'myfatoorah.webhook' => 'payment_webhook',
                    default => $action === AdminAuthController::class.'@login' ? 'admin_login' : 'application',
                },
                'failure_category' => match (true) {
                    $exception instanceof ValidationException => 'validation',
                    $exception instanceof AuthenticationException => 'authentication',
                    $exception instanceof AuthorizationException => 'authorization',
                    $exception instanceof PDOException => 'database',
                    default => 'unexpected',
                },
            ], fn ($value) => $value !== null);

            if (config('logging.exception_locations', true)) {
                $frames = $this->applicationFrames($exception);
                if ($frames !== []) {
                    $metadata['application_frames'] = $frames;
                }
            }

            $this->writeReport($exception, $metadata);
        } catch (Throwable) {
            // Keep reporting failures from replacing the original HTTP response.
            if (function_exists('error_log')) {
                @error_log('Application exception reporting failed.');
            }
        } finally {
            $this->reporting = false;
        }
    }

    private function boundedLabel(?string $label): ?string
    {
        return $label !== null && strlen($label) <= 200 ? $label : null;
    }

    private function applicationFrames(Throwable $exception): array
    {
        $directory = realpath(app_path());
        if ($directory === false) {
            return [];
        }

        $prefix = str_replace('\\', '/', $directory).'/';
        $locations = [['file' => $exception->getFile(), 'line' => $exception->getLine()]];
        $frames = [];

        foreach (array_merge($locations, array_slice($exception->getTrace(), 0, 32)) as $location) {
            $file = str_replace('\\', '/', $location['file'] ?? '');
            $line = $location['line'] ?? 0;
            if ($line < 1 || ! str_starts_with($file, $prefix)) {
                continue;
            }

            $relative = substr($file, strlen($prefix));
            if (strlen($relative) > 180 || ! preg_match('~\A(?:[A-Za-z0-9_]+/)*[A-Za-z0-9_]+\.php\z~', $relative)) {
                continue;
            }

            // Exclude symlinks into other directories and emit only the checked relative name.
            $canonical = realpath($file);
            if ($canonical === false || str_replace('\\', '/', $canonical) !== $file) {
                continue;
            }

            $frames[$relative.':'.$line] = ['file' => 'app/'.$relative, 'line' => $line];
            if (count($frames) === 5) {
                break;
            }
        }

        return array_values($frames);
    }

    private function writeReport(Throwable $exception, array $metadata): void
    {
        $standard = null;
        $standardWritten = false;
        $failed = false;

        // Bypass Laravel's shared context. Each destination receives only the same safe fields.
        if ($this->shouldReport($exception)) {
            try {
                $standard = Log::driver()->getLogger();
                $level = Arr::first($this->levels, fn ($level, $type) => $exception instanceof $type, LogLevel::ERROR);
                $standard->log($level, 'Application exception', $metadata);
                $standardWritten = true;
            } catch (Throwable) {
                $failed = true;
            }
        }

        try {
            $json = Log::channel('json')->getLogger();
            if (! $standardWritten || $json !== $standard) {
                $json->debug('Application exception', $metadata);
            }
        } catch (Throwable) {
            $failed = true;
        }

        if ($failed && function_exists('error_log')) {
            @error_log('Application exception log destination failed. Event '.$metadata['event_id']);
        }
    }
}
