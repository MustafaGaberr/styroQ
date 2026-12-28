<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Middleware\OrderReceiptAccess;
use App\Models\User;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as GoogleUser;
use TypeError;

class SocialController extends Controller
{
    public function redirect()
    {
        return Socialite::driver('google')->redirect();
    }

    public function callback(Request $request)
    {
        $reconfirmUserId = $request->session()->pull(AccountController::RECONFIRM_USER_SESSION_KEY);
        $signedIn = $request->user('web');

        if ($reconfirmUserId !== null) {
            try {
                $identity = Socialite::driver('google')->user();
                $isMatch = $identity instanceof GoogleUser
                    && $signedIn !== null
                    && (string) $signedIn->getAuthIdentifier() === (string) $reconfirmUserId
                    && filled($signedIn->google_id)
                    && is_string($identity->getId())
                    && hash_equals((string) $signedIn->google_id, (string) $identity->getId());
            } catch (Exception | TypeError) {
                $isMatch = false;
            }

            if ($isMatch) {
                $request->session()->regenerate();
                $request->session()->put(AccountController::RECONFIRMED_AT_SESSION_KEY, now()->timestamp);

                return redirect()->route('web.account.profile')
                    ->with('account_success', __('web.identity_confirmed'))
                    ->withHeaders(['Cache-Control' => 'private, no-store']);
            }

            return redirect()->route('web.account.profile')
                ->withErrors(['password' => __('web.google_reconfirm_failed')], 'password')
                ->withHeaders(['Cache-Control' => 'private, no-store']);
        }

        try {
            $identity = Socialite::driver('google')->user();
            $user = $identity instanceof GoogleUser
                ? $this->resolveGoogleUser($identity, $signedIn)
                : null;
        } catch (Exception | TypeError) {
            $user = null;
        }

        if (! $user) {
            return redirect()->route('web.login.show')->withErrors([
                'email' => 'Unable to sign in with Google. If you already have a StyroQ account, sign in with your password first.',
            ]);
        }

        Auth::guard('web')->login($user);

        return OrderReceiptAccess::redirectAfterLogin($request);
    }

    private function resolveGoogleUser(GoogleUser $identity, ?User $signedIn): ?User
    {
        $subject = $identity->getId();
        if (! is_string($subject) || ! preg_match('/\A[!-~]{1,255}\z/', $subject)) {
            return null;
        }

        $matches = User::where('google_id', $subject)->limit(2)->get();
        if ($matches->isNotEmpty()) {
            return $matches->count() === 1 && $matches->first()->google_id === $subject
                ? $matches->first()
                : null;
        }

        $email = $identity->getEmail();
        $claims = $identity->getRaw();
        if (($claims['email_verified'] ?? null) !== true || ! is_string($email)
            || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return null;
        }

        return $this->linkOrRegister($subject, $email, $identity, $signedIn);
    }

    private function linkOrRegister(string $subject, string $email, GoogleUser $identity, ?User $signedIn): ?User
    {
        $connection = DB::connection();
        // The recovered MySQL schema has no unique Google ID index.
        $lock = $connection->getDriverName() === 'mysql' ? hash('sha256', 'styroq-google:'.$subject) : null;
        $locked = false;

        try {
            return $connection->transaction(function () use ($connection, $lock, &$locked, $subject, $email, $identity, $signedIn) {
                if ($lock !== null) {
                    $result = $connection->selectOne('SELECT GET_LOCK(?, 5) AS acquired', [$lock], false);
                    $locked = (int) $result->acquired === 1;
                    if (! $locked) {
                        return null;
                    }
                }

                if (User::where('google_id', $subject)->exists()) {
                    return null;
                }

                $user = User::where('email', $email)->lockForUpdate()->first();
                if ($user) {
                    // Password registration does not prove email ownership. Require the existing local session too.
                    if (strcasecmp($user->email, $email) !== 0 || ! $user->is($signedIn)
                        || ($user->google_id !== null && $user->google_id !== '')) {
                        return null;
                    }

                    $user->update(['google_id' => $subject]);

                    return $user;
                }

                $domain = $identity->getRaw()['hd'] ?? null;
                if (! str_ends_with(strtolower($email), '@gmail.com')
                    && (! is_string($domain) || ! filter_var($domain, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME))) {
                    return null;
                }

                $name = $identity->getName();

                return User::create([
                    'name' => is_string($name) && trim($name) !== '' ? mb_substr($name, 0, 255) : $email,
                    'email' => $email,
                    'google_id' => $subject,
                ]);
            });
        } finally {
            if ($locked) {
                $connection->selectOne('SELECT RELEASE_LOCK(?)', [$lock], false);
            }
        }
    }
}
