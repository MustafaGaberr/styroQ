<header>
    <!--Mobile Header-->
    <div class="mobile-header bg-dark typo-dark">
        <div class="mobile-header-inner">
            <div class="sticky-outer">
                <div class="sticky-head">
                    <div class="basic-container clearfix" dir="{{__('web.dir')}}">
                        <ul class="nav mobile-header-items pull-left">
                            <li class="nav-item"><a href="#mobile-menu" class="zmm-toggle img-before" aria-label="Menu" aria-expanded="false"><i class="ti-menu" aria-hidden="true"></i></a></li>
                        </ul>
                        <ul class="nav mobile-header-items pull-center">
                            <li>
                                <a href="{{route('web.home')}}" class="img-before"><img src="{{asset('storages/images/site/'.$data['logo_image'])}}" class="img-fluid changeable-dark" title="StyroQ" width="110" height="30" alt="Logo"></a>
                            </li>
                        </ul>
                        <ul class="nav mobile-header-items pull-right">
                            <li class="nav-item">
                                {{-- <a href="#" class="img-before overlay-search-switch"><i class="icon-magnifier icons"></i></a> --}}
                            </li>
                        </ul>
                    </div>
                    <!-- .basic-container -->
                </div>
                <!-- .sticky-head -->
            </div>
            <!-- .sticky-outer -->
        </div>
        <!-- .mobile-header-inner -->
    </div>
    <!-- .mobile-header -->
    <!--Header-->
    <div class="header-inner header-1">
        <!--Topbar-->
        <div class="topbar full-view-switch semi-dark">
            <div class="basic-container clearfix typo-dark" dir="{{__('web.dir')}}">
                <ul class="nav topbar-items pull-left">
                    <li class="nav-item">
                        <div class="header-address">
                            <img src="{{asset('web_assets/images/7.AL-QatamiLogo-12-white.png')}}" title="Al-Qatami Logo" class="img-fluid changeable-dark" width="75" height="44" alt="Al-Qatami">
                            
                            {{-- <span class="ti-headphone-alt theme-color"></span>  --}}
                            <a href="tel:{{$data['hotline']}}">
                                {{-- {{$data['hotline']}} --}}
                                <img src="{{asset('web_assets/images/viber_image_2022-06-13_10-04-46-943 copy.png')}}" title="{{__('web.call_us')}}" class="img-fluid changeable-dark" width="75" height="21" alt="{{__('web.call_us')}}">
                            </a>
                            <span class="ti-email theme-color" aria-hidden="true"></span>
                            <a href="mailto:{{$data['email']}}">{{$data['email']}}</a>
                        </div>
                    </li>
                </ul>
                <ul class="nav topbar-items pull-right">
                    <li class="nav-item">
                        <div class="social-icons typo-white">
                            <a href="{{$data['facebook']}}" class="social-fb" aria-label="Facebook"><span class="ti-facebook" aria-hidden="true"></span></a>
                            <a href="{{$data['instagram']}}" class="social-instagram" aria-label="Instagram"><span class="ti-instagram" aria-hidden="true"></span></a>
                            <a href="{{$data['youtube']}}" class="social-youtube" aria-label="YouTube"><span class="ti-youtube" aria-hidden="true"></span></a>
                            <a href="{{$data['linkedin']}}" class="social-fb" aria-label="LinkedIn"><span class="ti-linkedin" aria-hidden="true"></span></a>
                        </div>
                    </li>								
                </ul>
            </div>
        </div>
        <!--Topbar-->
        <!--Sticky part-->
        <div class="sticky-outer full-dark">
            <div class="sticky-head">
                <!--Navbar-->
                <nav class="navbar">
                    <div class="basic-container clearfix">
                        <div class="navbar-inner" dir="{{__('web.dir')}}">
                            <!--Overlay Menu Switch-->
                            <ul class="nav navbar-items pull-{{__('web.lang')=='en'?'left':'right'}}">
                                <li class="list-item">
                                    <a href="{{route('web.home')}}" class="logo-general"><img src="{{asset('storages/images/site/'.$data['logo_image'])}}" title="StyroQ" class="img-fluid changeable-light" width="132" height="36" alt="Logo" /></a>
                                    <a href="{{route('web.home')}}" class="logo-sticky"><img src="{{asset('storages/images/site/'.$data['logo_image'])}}"  title="StyroQ" class="img-fluid changeable-light" width="128" height="35" alt="Logo" /></a>
                                </li>
                            </ul>
                            <!-- Menu -->
                            <ul class="nav navbar-items pull-{{__('web.lang')=='en'?'right':'left'}}">
                                <!--List Item-->
                                <li class="list-item">
                                    <ul class="nav navbar-main theme-main-menu">
                                        <li class="{{Route::currentRouteName()=='web.home'?'active':''}} menu-item">
                                            <a href="{{route('web.home')}}">{{__('web.home')}}</a>
                                        </li>
                                        <li class="dropdown menu-item dropdown-sub"><a href="#products-submenu" aria-haspopup="true" aria-expanded="false" aria-controls="products-submenu" onclick="event.preventDefault();">{{__('web.products')}}</a>
                                            <ul id="products-submenu" class="dropdown-menu">
                                                @foreach ($categories as $category)
                                                <li><a href="{{route('web.category', $category->slug)}}">{{app()->getLocale()=='ar'?$category->name_ar:$category->name_en}}</a></li>
                                                @endforeach
                                            </ul>
                                        </li>
                                        <li class="{{Route::currentRouteName()=='web.contact'?'active':''}} menu-item">
                                            <a href="{{route('web.contact')}}">{{__('web.contact')}}</a>
                                        </li>
                                        <li class="{{Route::currentRouteName()=='web.resources'?'active':''}} menu-item">
                                            <a href="{{route('web.resources')}}">{{__('web.resources')}}</a>
                                        </li>
                                        <li class="{{Route::currentRouteName()=='web.shop'?'active':''}} menu-item">
                                            <a href="{{route('web.shop')}}" class="header-shop-link"><svg class="styroq-cart-svg" xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><circle cx="9" cy="21" r="1"></circle><circle cx="20" cy="21" r="1"></circle><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path></svg>{{__('web.shop')}}</a>
                                        </li>
                                        <li class="{{Route::currentRouteName()=='web.blogs'?'active':''}} menu-item">
                                            <a href="{{route('web.blogs')}}"> {{__('web.blogs')}}</a>
                                        </li>
                                        
                                        @if (Auth::user())
                                        <li class="dropdown menu-item dropdown-sub{{ request()->routeIs('web.account.*', 'web.shop.showorder') ? ' active' : '' }}"><a href="{{ route('web.account.profile') }}" aria-haspopup="true" aria-expanded="false">{{__('web.user_welcome', ['name' => explode(' ', trim(Auth::user()->name))[0]])}}</a>
                                            <ul class="dropdown-menu">
                                                <li class="{{ request()->routeIs('web.account.profile') ? 'active' : '' }}">
                                                    <a href="{{ route('web.account.profile') }}">
                                                        @include('web.partials.icon', ['name' => 'user']){{ __('web.my_account') }}
                                                    </a>
                                                </li>
                                                <li class="{{ request()->routeIs('web.account.orders', 'web.shop.showorder') ? 'active' : '' }}">
                                                    <a href="{{ route('web.account.orders') }}">
                                                        @include('web.partials.icon', ['name' => 'orders']){{ __('web.my_orders') }}
                                                    </a>
                                                </li>
                                                <li>
                                                    <a href="{{ route('web.logout') }}" onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
                                                        @include('web.partials.icon', ['name' => 'logout']){{__('web.logout')}}
                                                    </a>
                                                </li>
                                            </ul>
                                        </li>
                                        <li class="menu-item header-cart-item">
                                            @php
                                            $cart = \App\Repository\Facades\ShopCartFacade::count(Auth::user()->id);
                                            $cartQty = max(0, (int) $cart);
                                            $cartDigits = min(4, strlen((string) $cartQty));
                                            @endphp
                                            <a href="{{route('web.cart.index')}}" class="header-cart-link" aria-label="{{__('web.cart')}}">
                                                <span class="header-cart-icon-wrap">
                                                    <svg class="styroq-cart-svg" xmlns="http://www.w3.org/2000/svg" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                                                        <circle cx="9" cy="21" r="1"></circle>
                                                        <circle cx="20" cy="21" r="1"></circle>
                                                        <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path>
                                                    </svg>
                                                    <span id="header-cart-count" data-cart-count="{{$cartQty}}" data-cart-digits="{{$cartDigits}}" class="bg-info rounded-circle header-cart-badge" style="{{$cartQty > 0 ? '' : 'display:none;'}}">{{$cartQty}}</span>
                                                </span>
                                            </a>
                                        </li>
                                        @else
                                        <li class="{{Route::currentRouteName()=='web.login.show'?'active':''}} menu-item">
                                            <a href="{{route('web.login.show')}}" class="header-login-link">@include('web.partials.icon', ['name' => 'user']){{__('web.login')}}</a>
                                        </li>
                                        @endif
                                        
                                        {{-- <li class="{{Route::currentRouteName()=='web.contact'?'active':''}} menu-item"><a href="{{route('web.contact')}}">{{__('web.contact')}}</a> --}}
                                            <li class="menu-item">
                                                @if (__('web.lang')=='ar')
                                                <a href="{{ LaravelLocalization::getLocalizedURL('en') }}" class="header-lang-link">EN</a>    
                                                @else
                                                <a href="{{ LaravelLocalization::getLocalizedURL('ar') }}" class="header-lang-link">AR</a>    
                                                @endif
                                            </li>									
                                        </ul>
                                    </li>
                                </ul>
                                <!-- Menu -->
                                <form action="{{route('web.logout')}}" method="post" id="logout-form" style="display: none;">@csrf</form>
                            </div>
                        </div>
                    </nav>
                </div>
                <!--sticky-head-->
            </div>
            <!--sticky-outer-->
        </div>
        <script>
            window.updateHeaderCartCount = function (count) {
                var normalized = Math.max(0, parseInt(count, 10) || 0);
                var text = String(normalized);
                var digits = text.length >= 4 ? '4' : String(text.length);
                document.querySelectorAll('[data-cart-count]').forEach(function (el) {
                    el.textContent = text;
                    el.setAttribute('data-cart-count', text);
                    el.setAttribute('data-cart-digits', digits);
                    el.style.display = normalized > 0 ? '' : 'none';
                });
            };
        </script>
    </header>