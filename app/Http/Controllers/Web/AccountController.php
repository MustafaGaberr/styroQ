<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Shop\Order;
use App\Rules\NoEmailLineBreaks;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class AccountController extends Controller
{
    private const CACHE_CONTROL = 'private, no-store';

    public function profile(Request $request): Response
    {
        $user = $request->user('web');
        $ordersCount = Order::where('user_id', $user->getAuthIdentifier())
            ->whereNull('archived_at')
            ->count();
        $hasPassword = filled($user->password);
        $isGoogleLinked = filled($user->google_id);

        return $this->privateView('web.account.profile', compact(
            'user',
            'ordersCount',
            'hasPassword',
            'isGoogleLinked',
        ));
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $user = $request->user('web');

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

        // Explicit allowlist: never modify google_id, password, id, or remember_token.
        $user->forceFill([
            'name' => trim($validated['name']),
            'email' => trim($validated['email']),
        ])->save();

        return $this->privateRedirect(route('web.account.profile'))
            ->with('account_success', __('web.profile_updated'));
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $user = $request->user('web');
        $hasPassword = filled($user->password);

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

        // Explicit allowlist: never modify google_id, email, or name.
        $user->forceFill([
            'password' => Hash::make($validated['password']),
        ])->save();

        $request->session()->regenerate();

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
