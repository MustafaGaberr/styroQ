@php
    $user = $user ?? auth()->user();
    $ordersCount = $ordersCount ?? 0;
    $nameParts = preg_split('/\s+/u', trim((string) $user->name)) ?: [];
    $initials = mb_strtoupper(mb_substr($nameParts[0] ?? 'U', 0, 1) . (isset($nameParts[1]) ? mb_substr($nameParts[1], 0, 1) : ''));
@endphp

<aside class="sq-account-nav-card" aria-label="{{ __('web.account_nav_label') }}">
    <div class="sq-account-user-summary">
        <span class="sq-account-avatar" aria-hidden="true">{{ $initials }}</span>
        <div class="sq-account-user-meta">
            <div class="sq-account-user-name">{{ $user->name }}</div>
            <div class="sq-account-user-email" dir="ltr">{{ $user->email }}</div>
        </div>
    </div>
    <nav aria-label="{{ __('web.account_nav_label') }}">
        <ul class="sq-account-nav-list">
            <li>
                <a href="{{ route('web.account.profile') }}"
                   class="sq-account-nav-link{{ request()->routeIs('web.account.profile') ? ' is-active' : '' }}"
                   @if(request()->routeIs('web.account.profile')) aria-current="page" @endif>
                    @include('web.partials.icon', ['name' => 'user'])
                    <span>{{ __('web.my_account') }}</span>
                </a>
            </li>
            <li>
                <a href="{{ route('web.account.orders') }}"
                   class="sq-account-nav-link{{ request()->routeIs('web.account.orders', 'web.shop.showorder') ? ' is-active' : '' }}"
                   @if(request()->routeIs('web.account.orders')) aria-current="page" @endif>
                    @include('web.partials.icon', ['name' => 'orders'])
                    <span>{{ __('web.my_orders') }}</span>
                    <span class="sq-account-nav-badge">{{ (int) $ordersCount }}</span>
                </a>
            </li>
            <li>
                <a href="{{ route('web.cart.index') }}" class="sq-account-nav-link">
                    @include('web.partials.icon', ['name' => 'cart'])
                    <span>{{ __('web.cart') }}</span>
                </a>
            </li>
            <li class="sq-account-nav-divider" role="separator" aria-hidden="true"></li>
            <li>
                <a href="{{ route('web.logout') }}"
                   class="sq-account-nav-link sq-account-nav-link--logout"
                   onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
                    @include('web.partials.icon', ['name' => 'logout'])
                    <span>{{ __('web.logout') }}</span>
                </a>
            </li>
        </ul>
    </nav>
</aside>
