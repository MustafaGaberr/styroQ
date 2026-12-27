<?php

namespace App\Http\Middleware;

use Closure;
use Exception;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Normalizer;
use Symfony\Component\HttpFoundation\Response;

class ThrottleAuthentication
{
    public const AUTHENTICATED = 'styroq.auth.password_authenticated';

    private const LIMITS = [
        // [IP attempts per minute, account attempts, account window in seconds]
        'customer' => [60, 5, 60],
        'admin' => [30, 5, 300],
        'recovery' => [30, 3, 900],
        'account' => [30, 5, 300],
    ];

    public function handle(Request $request, Closure $next, string $flow): Response
    {
        [$ipAttempts, $accountAttempts, $accountWindow] = self::LIMITS[$flow];
        $prefix = 'styroq:auth:'.$flow.':';
        $ip = inet_pton($request->ip() ?? '') ?: 'unknown';
        $ipKey = $prefix.'ip:'.hash('sha256', $ip);
        if ($flow === 'account' && $request->user('web')) {
            $accountKey = $prefix.'user:'.hash_hmac('sha256', (string) $request->user('web')->getAuthIdentifier(), (string) config('app.key'));
        } else {
            $account = $this->normalizedEmail($request->input('email'));
            $accountKey = $account === null
                ? null
                : $prefix.'account:'.hash_hmac('sha256', $account, (string) config('app.key'));
        }

        try {
            $retryAfter = $this->reserve($ipKey, $ipAttempts, 60);
            if ($retryAfter === null && $accountKey !== null) {
                $retryAfter = $this->reserve($accountKey, $accountAttempts, $accountWindow);
            }
        } catch (LockTimeoutException) {
            $retryAfter = 1;
        } catch (Exception) {
            Log::warning('Authentication rate limiter store unavailable.');

            return $this->rejected($request, $flow, 503, 10, 'Authentication is temporarily unavailable.');
        }

        if ($retryAfter !== null) {
            return $this->rejected($request, $flow, 429, $retryAfter, 'Too many attempts. Please try again later.');
        }

        $response = $next($request);

        if ($accountKey !== null && $request->attributes->get(self::AUTHENTICATED) === true) {
            try {
                $this->withLock($accountKey, fn () => RateLimiter::clear($accountKey));
            } catch (Exception) {
                Log::warning('Authentication rate limiter could not clear a successful login counter.');
            }
        }

        return $response;
    }

    private function reserve(string $key, int $attempts, int $seconds): ?int
    {
        return $this->withLock($key, function () use ($key, $attempts, $seconds) {
            if (RateLimiter::tooManyAttempts($key, $attempts)) {
                return max(1, RateLimiter::availableIn($key));
            }

            RateLimiter::hit($key, $seconds);

            return null;
        });
    }

    private function withLock(string $key, Closure $operation): mixed
    {
        // FileStore increments read and write separately, so serialize each bucket across PHP workers.
        return Cache::store(config('cache.limiter'))->lock($key.':lock', 5)
            ->betweenBlockedAttemptsSleepFor(20)->block(2, $operation);
    }

    private function normalizedEmail(mixed $input): ?string
    {
        if (! is_string($input) || strlen($input) > 1020 || ! str_contains($input, '@')) {
            return null;
        }

        // Fold common case, accent and compatibility variants matched by MySQL's email collation.
        $email = Normalizer::normalize(mb_convert_case(trim($input), MB_CASE_FOLD, 'UTF-8'), Normalizer::FORM_KD);

        return $email === false ? null : preg_replace('/[\p{M}\p{Cf}]+/u', '', $email);
    }

    private function rejected(Request $request, string $flow, int $status, int $retryAfter, string $message): Response
    {
        $headers = ['Retry-After' => (string) $retryAfter, 'Cache-Control' => 'private, no-store'];

        if ($flow === 'admin' || $request->expectsJson()) {
            return response()->json([$flow === 'admin' ? 'error' : 'message' => $message], $status, $headers);
        }

        return response($message, $status, $headers + ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}
