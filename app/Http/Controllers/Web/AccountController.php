<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Middleware\ThrottleAuthentication;
use App\Mail\AccountEmailChangeNoticeMail;
use App\Mail\AccountReconfirmationMail;
use App\Mail\VerifyAccountEmailChangeMail;
use App\Models\Shop\Order;
use App\Models\User;
use App\Rules\NoEmailLineBreaks;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Laravel\Socialite\Facades\Socialite;

class AccountController extends Controller
{
    public const RECONFIRMED_AT_SESSION_KEY = 'styroq.account.reconfirmed_at';
    public const RECONFIRM_USER_SESSION_KEY = 'styroq.account.reconfirm_user_id';
    private const CACHE_CONTROL = 'private, no-store';
    private const RECONFIRM_MAX_AGE_SECONDS = 600;
    private const PENDING_EMAIL_TTL_SECONDS = 1800;
    private const EMAIL_RECONFIRM_TTL_SECONDS = 900;

    public function profile(Request $request): Response
    {
        $user = $request->user('web');
        $ordersCount = Order::where('user_id', $user->getAuthIdentifier())
            ->whereNull('archived_at')
            ->count();
        $hasPassword = filled($user->password);
        $isGoogleLinked = filled($user->google_id);
        $isRecentlyReconfirmed = $this->isRecentlyReconfirmed($request);
        $pendingRecord = Cache::get($this->pendingEmailCacheKey($user->getAuthIdentifier()));
        $pendingEmail = (is_array($pendingRecord) && isset($pendingRecord['new_email']) && is_string($pendingRecord['new_email'])
            && isset($pendingRecord['old_email']) && strcasecmp((string) $pendingRecord['old_email'], (string) $user->email) === 0)
            ? $pendingRecord['new_email']
            : null;

        return $this->privateView('web.account.profile', compact(
            'user',
            'ordersCount',
            'hasPassword',
            'isGoogleLinked',
            'isRecentlyReconfirmed',
            'pendingEmail',
        ));
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $user = $request->user('web');
        $hasPassword = filled($user->password);

        $validated = $request->validateWithBag('profile', [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'bail',
                'required',
                'string',
                'max:254',
                new NoEmailLineBreaks($request),
                'email',
                Rule::unique('users', 'email')->ignore($user->getAuthIdentifier()),
            ],
        ]);

        $newName = trim($validated['name']);
        $newEmail = trim($validated['email']);
        $emailChanged = strcasecmp($newEmail, (string) $user->email) !== 0;

        if (! $emailChanged) {
            $request->attributes->set(ThrottleAuthentication::AUTHENTICATED, true);
            // Explicit allowlist: never modify google_id, password, id, or remember_token.
            $user->forceFill([
                'name' => $newName,
            ])->save();

            return $this->privateRedirect(route('web.account.profile'))
                ->with('account_success', __('web.profile_updated'));
        }

        // Changing account email requires fresh identity confirmation AND verification of the new mailbox.
        if ($hasPassword) {
            $currentPassword = (string) $request->input('current_password', '');
            if ($currentPassword === '' || ! Hash::check($currentPassword, (string) $user->password)) {
                return back()
                    ->withInput($request->only('name', 'email'))
                    ->withErrors(['current_password' => $currentPassword === ''
                        ? __('web.current_password_required_for_email')
                        : __('web.current_password_incorrect')], 'profile')
                    ->withHeaders(['Cache-Control' => self::CACHE_CONTROL]);
            }
        } elseif (! $this->isRecentlyReconfirmed($request)) {
            return back()
                ->withInput($request->only('name', 'email'))
                ->withErrors(['email' => __('web.fresh_confirmation_required')], 'profile')
                ->withHeaders(['Cache-Control' => self::CACHE_CONTROL]);
        }

        $request->attributes->set(ThrottleAuthentication::AUTHENTICATED, true);

        // Save name immediately if updated; NEVER activate the new email until verified.
        if ($newName !== (string) $user->name) {
            $user->forceFill(['name' => $newName])->save();
        }

        $rawToken = Str::random(64);
        $oldEmail = (string) $user->email;
        $locale = app()->getLocale();

        Cache::put(
            $this->pendingEmailCacheKey($user->getAuthIdentifier()),
            [
                'token_hash' => hash('sha256', $rawToken),
                'new_email' => $newEmail,
                'old_email' => $oldEmail,
                'requested_at' => now()->timestamp,
            ],
            self::PENDING_EMAIL_TTL_SECONDS
        );

        $verificationUrl = URL::temporarySignedRoute(
            'web.account.email.verify',
            now()->addSeconds(self::PENDING_EMAIL_TTL_SECONDS),
            [
                'id' => $user->getAuthIdentifier(),
                'token' => $rawToken,
            ]
        );

        Mail::to($newEmail)->send(new VerifyAccountEmailChangeMail($verificationUrl, $newEmail, $locale));
        Mail::to($oldEmail)->send(new AccountEmailChangeNoticeMail($newEmail, $locale));

        return $this->privateRedirect(route('web.account.profile'))
            ->with('account_success', __('web.email_verification_sent', ['email' => $newEmail]));
    }

    public function verifyEmailChange(Request $request, string $id, string $token): RedirectResponse
    {
        $user = $request->user('web');

        if ((string) $user->getAuthIdentifier() !== (string) $id || ! $request->hasValidSignature()) {
            return $this->privateRedirect(route('web.account.profile'))
                ->withErrors(['email' => __('web.email_verification_invalid')], 'profile');
        }

        $cacheKey = $this->pendingEmailCacheKey($user->getAuthIdentifier());
        $pending = Cache::get($cacheKey);

        if (
            ! is_array($pending)
            || ! isset($pending['token_hash'], $pending['new_email'], $pending['old_email'])
            || ! is_string($pending['token_hash'])
            || ! is_string($pending['new_email'])
            || ! is_string($pending['old_email'])
            || ! hash_equals($pending['token_hash'], hash('sha256', $token))
            || strcasecmp($pending['old_email'], (string) $user->email) !== 0
        ) {
            return $this->privateRedirect(route('web.account.profile'))
                ->withErrors(['email' => __('web.email_verification_invalid')], 'profile');
        }

        $pendingEmail = trim($pending['new_email']);
        $oldEmail = (string) $user->email;

        $activated = DB::transaction(function () use ($user, $pendingEmail, $oldEmail): bool {
            $lockedUser = User::whereKey($user->getAuthIdentifier())->lockForUpdate()->firstOrFail();
            $exists = User::whereRaw('LOWER(email) = ?', [strtolower($pendingEmail)])
                ->where('id', '!=', $lockedUser->getAuthIdentifier())
                ->exists();

            if ($exists) {
                return false;
            }

            // Explicit allowlist: preserve google_id, password, and historical shop_orders.email untouched.
            $lockedUser->forceFill([
                'email' => $pendingEmail,
                'remember_token' => Str::random(60),
            ])->save();

            // Invalidate any outstanding password-reset tokens for both old and new addresses.
            if (DB::getSchemaBuilder()->hasTable('password_resets')) {
                DB::table('password_resets')
                    ->whereIn('email', array_unique([$oldEmail, $pendingEmail]))
                    ->delete();
            }

            return true;
        });

        Cache::forget($cacheKey);
        $request->session()->forget(self::RECONFIRMED_AT_SESSION_KEY);

        if (! $activated) {
            return $this->privateRedirect(route('web.account.profile'))
                ->withErrors(['email' => __('web.email_already_taken')], 'profile');
        }

        $freshUser = $user->fresh();
        Auth::guard('web')->setUser($freshUser);
        $request->session()->regenerate();
        $request->session()->regenerateToken();

        return $this->privateRedirect(route('web.account.profile'))
            ->with('account_success', __('web.email_updated_verified'));
    }

    public function cancelEmailChange(Request $request): RedirectResponse
    {
        $user = $request->user('web');
        Cache::forget($this->pendingEmailCacheKey($user->getAuthIdentifier()));

        return $this->privateRedirect(route('web.account.profile'))
            ->with('account_success', __('web.email_change_cancelled'));
    }

    public function startGoogleReconfirmation(Request $request)
    {
        $user = $request->user('web');
        if (! filled($user->google_id)) {
            return $this->privateRedirect(route('web.account.profile'))
                ->withErrors(['password' => __('web.google_reconfirm_failed')], 'password');
        }

        $request->session()->put(self::RECONFIRM_USER_SESSION_KEY, $user->getAuthIdentifier());

        return Socialite::driver('google')->redirect();
    }

    public function sendEmailReconfirmation(Request $request): RedirectResponse
    {
        $user = $request->user('web');
        $rawToken = Str::random(64);
        $email = (string) $user->email;

        Cache::put(
            $this->reconfirmCacheKey($user->getAuthIdentifier()),
            [
                'token_hash' => hash('sha256', $rawToken),
                'email' => $email,
                'requested_at' => now()->timestamp,
            ],
            self::EMAIL_RECONFIRM_TTL_SECONDS
        );

        $url = URL::temporarySignedRoute(
            'web.account.reconfirm.verify',
            now()->addSeconds(self::EMAIL_RECONFIRM_TTL_SECONDS),
            [
                'id' => $user->getAuthIdentifier(),
                'token' => $rawToken,
            ]
        );

        Mail::to($email)->send(new AccountReconfirmationMail($url, app()->getLocale()));
        $request->attributes->set(ThrottleAuthentication::AUTHENTICATED, true);

        return $this->privateRedirect(route('web.account.profile'))
            ->with('account_success', __('web.reconfirmation_link_sent'));
    }

    public function verifyEmailReconfirmation(Request $request, string $id, string $token): RedirectResponse
    {
        $user = $request->user('web');

        if ((string) $user->getAuthIdentifier() !== (string) $id || ! $request->hasValidSignature()) {
            return $this->privateRedirect(route('web.account.profile'))
                ->withErrors(['password' => __('web.reconfirmation_invalid')], 'password');
        }

        $cacheKey = $this->reconfirmCacheKey($user->getAuthIdentifier());
        $record = Cache::get($cacheKey);

        if (
            ! is_array($record)
            || ! isset($record['token_hash'], $record['email'])
            || ! is_string($record['token_hash'])
            || ! is_string($record['email'])
            || ! hash_equals($record['token_hash'], hash('sha256', $token))
            || strcasecmp($record['email'], (string) $user->email) !== 0
        ) {
            return $this->privateRedirect(route('web.account.profile'))
                ->withErrors(['password' => __('web.reconfirmation_invalid')], 'password');
        }

        Cache::forget($cacheKey);
        $request->session()->regenerate();
        $request->session()->put(self::RECONFIRMED_AT_SESSION_KEY, now()->timestamp);

        return $this->privateRedirect(route('web.account.profile'))
            ->with('account_success', __('web.identity_confirmed'));
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $user = $request->user('web');
        $hasPassword = filled($user->password);

        if (! $hasPassword && ! $this->isRecentlyReconfirmed($request)) {
            return back()
                ->withErrors(['password' => __('web.fresh_confirmation_required')], 'password')
                ->withHeaders(['Cache-Control' => self::CACHE_CONTROL]);
        }

        $rules = [
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ];

        if ($hasPassword) {
            $rules['current_password'] = ['required', 'string'];
        }

        $validated = $request->validateWithBag('password', $rules);

        if ($hasPassword && ! Hash::check($validated['current_password'], $user->password)) {
            return back()
                ->withErrors(['current_password' => __('web.current_password_incorrect')], 'password')
                ->withHeaders(['Cache-Control' => self::CACHE_CONTROL]);
        }

        $request->attributes->set(ThrottleAuthentication::AUTHENTICATED, true);

        // Explicit allowlist: never modify google_id, email, or name.
        $user->forceFill([
            'password' => Hash::make($validated['password']),
            'remember_token' => Str::random(60),
        ])->save();

        // Invalidate outstanding password-reset tokens for this user.
        if (DB::getSchemaBuilder()->hasTable('password_resets')) {
            try {
                Password::broker()->deleteToken($user);
            } catch (\Throwable) {
                // Fall through to explicit delete below.
            }
            DB::table('password_resets')->where('email', $user->email)->delete();
        }

        $request->session()->forget(self::RECONFIRMED_AT_SESSION_KEY);
        Auth::guard('web')->setUser($user->fresh());
        $request->session()->regenerate();
        $request->session()->regenerateToken();

        return $this->privateRedirect(route('web.account.profile'))
            ->with('account_success', __('web.password_updated'));
    }

    public function orders(Request $request): Response
    {
        $user = $request->user('web');
        $orders = Order::with(['details.product', 'shipping_method'])
            ->where('user_id', $user->getAuthIdentifier())
            ->whereNull('archived_at')
            ->orderByDesc('id')
            ->paginate(10);

        $ordersCount = $orders->total();

        return $this->privateView('web.account.orders', compact(
            'user',
            'orders',
            'ordersCount',
        ));
    }

    private function isRecentlyReconfirmed(Request $request): bool
    {
        $timestamp = $request->session()->get(self::RECONFIRMED_AT_SESSION_KEY);
        if (! is_int($timestamp) && ! ctype_digit((string) $timestamp)) {
            return false;
        }

        $age = now()->timestamp - (int) $timestamp;

        return $age >= 0 && $age <= self::RECONFIRM_MAX_AGE_SECONDS;
    }

    private function pendingEmailCacheKey(int|string $userId): string
    {
        return 'styroq:pending-email:'.$userId;
    }

    private function reconfirmCacheKey(int|string $userId): string
    {
        return 'styroq:account-reconfirm:'.$userId;
    }

    private function privateView(string $view, array $data = []): Response
    {
        return response()->view($view, $data, 200, [
            'Cache-Control' => self::CACHE_CONTROL,
        ]);
    }

    private function privateRedirect(string $url): RedirectResponse
    {
        return redirect()->to($url, 302, [
            'Cache-Control' => self::CACHE_CONTROL,
        ]);
    }
}
