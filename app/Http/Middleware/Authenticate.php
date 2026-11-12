<?php

namespace App\Http\Middleware;

use Illuminate\Auth\Middleware\Authenticate as Middleware;

class Authenticate extends Middleware
{
    /**
     * Get the path the user should be redirected to when they are not authenticated.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return string|null
     */
    protected function redirectTo($request)
    {
        if (! $request->expectsJson()) {
            if ($request->routeIs('web.shop.showorder')) {
                $receipt = route('web.shop.showorder', ['order_id' => $request->route('order_id')], false);
                $request->session()->put('url.intended_receipt', $receipt);
            }

            return route('web.login.show');
        }
    }
}
