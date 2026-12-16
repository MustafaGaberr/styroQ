<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class OrderReceiptAccess
{
    private const CONTINUATION = 'url.intended_receipt';
    private const CACHE_CONTROL = 'private, no-store';

    public function handle(Request $request, Closure $next): Response
    {
        $orderId = $request->route('order_id');
        if (! is_string($orderId) || ! self::isOrderId($orderId)) {
            throw new NotFoundHttpException('Not Found', headers: ['Cache-Control' => self::CACHE_CONTROL]);
        }

        if ($request->user('web')) {
            $response = $next($request);
        } elseif ($request->expectsJson()) {
            $response = response()->json(['message' => 'Unauthenticated.'], 401);
        } else {
            $receipt = route('web.shop.showorder', ['order_id' => $orderId], false);
            if ($request->isMethod('GET') && self::isReceiptPath($receipt)) {
                $request->session()->put(self::CONTINUATION, $receipt);
            }

            // A standard guest redirect would also save the full incoming URL.
            $response = redirect()->route('web.login.show');
        }

        $response->headers->set('Cache-Control', self::CACHE_CONTROL);

        return $response;
    }

    public static function redirectAfterLogin(Request $request): RedirectResponse
    {
        $receipt = $request->session()->pull(self::CONTINUATION);

        return is_string($receipt) && self::isReceiptPath($receipt)
            ? redirect()->to($receipt)
            : redirect()->route('web.shop');
    }

    private static function isReceiptPath(string $path): bool
    {
        if (preg_match('~\A/(?:(?<locale>[a-zA-Z0-9-]+)/)?th/orders/(?<id>[0-9]+)\z~', $path, $parts) !== 1) {
            return false;
        }

        return ($parts['locale'] === '' || isset(config('laravellocalization.supportedLocales')[$parts['locale']]))
            && self::isOrderId($parts['id']);
    }

    private static function isOrderId(string $id): bool
    {
        return preg_match('/\A[1-9][0-9]*\z/', $id) === 1
            && filter_var($id, FILTER_VALIDATE_INT) !== false;
    }
}
