<?php

namespace App\Exceptions;

use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Request;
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
        if (!str_contains($exception->getMessage(), '.map')) {
            Log::channel('json')->debug(json_encode([
                "exception_type"=>get_class($exception),
                'message' => $exception->getMessage(),
                'userId' => auth()->user()?auth()->user()->id:null,
                'ip' => Request::ip(),
                'url' => Request::url(),
                'input' => Request::all(),
            ]));
        }
        
        parent::report($exception);
    }
    
    /**
    * Register the exception handling callbacks for the application.
    *
    * @return void
    */
    public function register()
    {
        $this->reportable(function (Throwable $e) {
            //
        });
    }
    
}
