<?php

namespace App\Exceptions;

use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Psr\Log\LogLevel;
use ReflectionClass;
use Throwable;

class Handler extends ExceptionHandler
{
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
    ];
    
    public function render($request, Throwable $exception)
    {
        $response = parent::render($request, $exception);

        if ($request->routeIs('web.shop.showorder')) {
            $response->headers->set('Cache-Control', 'private, no-store');
        }

        return $response;
    }

    public function report(Throwable $exception)
    {
        $exception = $this->mapException($exception);
        $request = $this->container->bound('request') ? $this->container->make('request') : null;
        $route = $request?->route();
        $method = $request?->getRealMethod();
        $class = new ReflectionClass($exception);
        $metadata = array_filter([
            'exception_type' => $class->isAnonymous() ? get_parent_class($exception) : $class->getName(),
            'http_method' => in_array($method, ['GET', 'HEAD', 'POST', 'PUT', 'PATCH', 'DELETE', 'OPTIONS', 'CONNECT', 'TRACE'], true)
                ? $method : null,
            'route_name' => $route?->getName(),
            'route_action' => $route?->getActionName(),
            'event_id' => (string) Str::uuid(),
        ], fn ($value) => $value !== null);

        // Skip Laravel's shared log context and never hand a raw exception to either logger.
        Log::channel('json')->getLogger()->debug('Application exception', $metadata);

        if ($this->shouldReport($exception)) {
            $level = Arr::first($this->levels, fn ($level, $type) => $exception instanceof $type, LogLevel::ERROR);
            Log::driver()->getLogger()->log($level, 'Application exception', $metadata);
        }
    }
}
