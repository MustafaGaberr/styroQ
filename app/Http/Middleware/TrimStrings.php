<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Foundation\Http\Middleware\TrimStrings as Middleware;

class TrimStrings extends Middleware
{
    public function handle($request, Closure $next)
    {
        $email = $request->input('email');

        // Preserve whether trimming would hide a line break from checkout validation.
        if (is_string($email) && strpbrk($email, "\r\n") !== false) {
            $request->attributes->set('email_contains_line_break', true);
        }

        return parent::handle($request, $next);
    }

    /**
     * The names of the attributes that should not be trimmed.
     *
     * @var array<int, string>
     */
    protected $except = [
        'current_password',
        'password',
        'password_confirmation',
    ];
}
