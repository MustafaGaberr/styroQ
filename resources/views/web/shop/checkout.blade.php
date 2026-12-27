@extends('web.layouts.app')

@section('title', config('app.name').' | '.__('web.checkout'))

@section('css')
<link href="https://cdn.jsdelivr.net/npm/sweetalert2@11.14.5/dist/sweetalert2.min.css" rel="stylesheet">
<link rel="stylesheet" href="{{asset('web_assets/css/phase07-checkout.css?v=05')}}" />
@endsection

@section('js')
<script src="https://cdn.jsdelivr.net/npm/vue@3.5.13/dist/vue.global.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/axios/1.7.8/axios.min.js" integrity="sha512-v8+bPcpk4Sj7CKB11+gK/FnsbgQ15jTwZamnBf/xDmiQDcgOIYufBo6Acu1y30vrk8gg5su4x0CG3zfPaq5Fcg==" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.14.5/dist/sweetalert2.all.min.js"></script>

@php
    $checkoutItems = collect($products)->map(function ($item) {
        $qty = max(1, (int) $item->qty);
        $originalUnitFils = (int) round((float) $item->price * 1000);
        $finalUnitFils = (int) round((float) $item->final_price * 1000);

        return [
            'id' => $item->id ?? null,
            'product_id' => $item->product_id ?? null,
            'name' => (string) $item->name,
            'qty' => $qty,
            'discount' => (float) ($item->discount ?? 0),
            'original_unit_fils' => $originalUnitFils,
            'final_unit_fils' => $finalUnitFils,
            'original_line_fils' => $originalUnitFils * $qty,
            'final_line_fils' => $finalUnitFils * $qty,
        ];
    })->values();

    $checkoutShipping = collect($shipping_methods)->map(function ($method) {
        return [
            'id' => $method->id,
            'name' => (string) $method->name,
            'cost' => (float) $method->cost,
            'cost_fils' => (int) round((float) $method->cost * 1000),
        ];
    })->values();

    $checkoutCountries = collect($countries)->map(function ($country) {
        return [
            'id' => $country->id,
            'name' => (string) $country->name,
        ];
    })->values();

    $serverOriginalSubtotalFils = (int) $checkoutItems->sum('original_line_fils');
    $serverDiscountedSubtotalFils = (int) $checkoutItems->sum('final_line_fils');
    $serverDiscountSavingsFils = max(0, $serverOriginalSubtotalFils - $serverDiscountedSubtotalFils);
    $hasOldInput = count(old()) > 0;
    $authUser = auth()->user();
    $checkoutUser = [
        'name' => (string) ($authUser?->name ?? ''),
        'email' => (string) ($authUser?->email ?? ''),
    ];
    $oldFormData = [
        'fname' => (string) old('fname', ''),
        'lname' => (string) old('lname', ''),
        'phone' => (string) old('phone', ''),
        'email' => (string) old('email', ''),
        'address_1' => (string) old('address_1', ''),
        'address_2' => (string) old('address_2', ''),
        'country_id' => (string) old('country_id', ''),
        'shipping_method_id' => (string) old('shipping_method_id', ''),
        'city' => (string) old('city', ''),
        'postcode' => (string) old('postcode', ''),
        'notes' => (string) old('notes', ''),
        'company' => (string) old('company', ''),
    ];
@endphp

@if(session()->has('success_message'))
<script type="text/javascript">
    document.addEventListener('DOMContentLoaded', function () {
        if (window.styroqToast) {
            window.styroqToast.success(@json(__('web.success_message')), {
                title: @json(__('web.thank_you')),
                duration: 4000
            });
        } else if (typeof Swal !== 'undefined') {
            Swal.fire({
                icon: 'success',
                title: @json(__('web.thank_you')),
                text: @json(__('web.success_message')),
            });
        }
    });
</script>
@endif

@if($errors->any())
<script type="text/javascript">
    document.addEventListener('DOMContentLoaded', function () {
        if (window.styroqToast) {
            window.styroqToast.error(@json($errors->first()), {
                id: 'checkout-errors',
                duration: 5000
            });
        }
    });
</script>
@endif

<script>
    const { createApp } = Vue;
    const checkoutSavingsTemplate = @json(__('web.cart_savings', ['amount' => '__AMOUNT__']));
    const [checkoutSavingsPrefix = '', checkoutSavingsSuffix = ''] = String(checkoutSavingsTemplate).split('__AMOUNT__');
    const checkoutLoadingLabel = @json(__('web.loading'));

    const checkoutApp = createApp({
        data() {
            return {
                cart: @json($checkoutItems),
                shipping_methods: @json($checkoutShipping),
                countries: @json($checkoutCountries),
                user: @json($checkoutUser),
                hasOldInput: @json($hasOldInput),
                serverOriginalSubtotalFils: @json($serverOriginalSubtotalFils),
                serverDiscountedSubtotalFils: @json($serverDiscountedSubtotalFils),
                serverDiscountSavingsFils: @json($serverDiscountSavingsFils),
                savingsPrefix: checkoutSavingsPrefix,
                savingsSuffix: checkoutSavingsSuffix,
                submitting: false,
                data: @json($oldFormData),
            };
        },
        created() {
            if (!this.hasOldInput && this.user) {
                const fullName = String(this.user.name || '').trim();
                const parts = fullName ? fullName.split(/\s+/) : [];
                this.data.fname = parts[0] || '';
                this.data.lname = parts.slice(1).join(' ') || '';
                this.data.email = String(this.user.email || '');
            }

            if (!this.data.shipping_method_id && this.shipping_methods.length > 0) {
                this.data.shipping_method_id = String(this.shipping_methods[0].id);
            }

            if (!this.data.country_id && this.countries.length > 0) {
                this.data.country_id = String(this.countries[0].id);
            }
        },
        mounted() {
            window.addEventListener('pageshow', (event) => {
                if (event.persisted || this.submitting) {
                    this.submitting = false;
                    if (window.styroqToast) {
                        window.styroqToast.dismiss('checkout-submit');
                    }
                }
            });
        },
        computed: {
            selectedShippingMethod() {
                if (!this.data.shipping_method_id) {
                    return null;
                }
                return this.shipping_methods.find(
                    (method) => String(method.id) === String(this.data.shipping_method_id)
                ) || null;
            },
            shippingCostFils() {
                return this.selectedShippingMethod ? Number(this.selectedShippingMethod.cost_fils) || 0 : 0;
            },
            originalTotalFils() {
                return (Number(this.serverOriginalSubtotalFils) || 0) + this.shippingCostFils;
            },
            payableTotalFils() {
                return (Number(this.serverDiscountedSubtotalFils) || 0) + this.shippingCostFils;
            },
            discountSavingsFils() {
                return Math.max(0, Number(this.serverDiscountSavingsFils) || 0);
            },
        },
        methods: {
            formatFils(fils) {
                const value = Number(fils);
                return Number.isFinite(value) ? (value / 1000).toFixed(3) : '0.000';
            },
            handleSubmit(event) {
                if (this.submitting) {
                    event.preventDefault();
                    return;
                }

                const form = event.target;
                if (form && typeof form.checkValidity === 'function' && !form.checkValidity()) {
                    return;
                }

                this.submitting = true;
                if (window.styroqToast) {
                    window.styroqToast.loading(checkoutLoadingLabel, { id: 'checkout-submit' });
                }
            },
        },
    }).mount('#cart-app');
</script>
@endsection

@section('content')
@php
    $isRtl = __('web.dir') === 'rtl';
@endphp

<!-- page-header -->
<div class="page-title-wrap typo-white sq-checkout-header" dir="{{__('web.dir')}}">
    <div class="page-title-wrap-inner section-bg-img" data-bg="{{asset('web_assets/images/bg/page-title-bg.jpg')}}">
        <span class="black-overlay"></span>
        <div class="container">
            <div class="row text-center">
                <div class="col-md-12">
                    <div class="page-title-inner">
                        <nav id="breadcrumb" class="breadcrumb mb-2" aria-label="Breadcrumb">
                            <a href="{{route('web.home')}}" class="theme-color">{{__('web.home')}}</a>
                            <a href="{{route('web.cart.index')}}" class="theme-color">{{__('web.cart')}}</a>
                            <span class="current" aria-current="page">{{__('web.checkout')}}</span>
                        </nav>
                        <h1 class="page-title mb-0">{{__('web.checkout')}}</h1>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<!-- page-header -->

<div class="content-wrapper pad-none sq-checkout-page" id="cart-app" dir="{{__('web.dir')}}">
    <div class="content-inner">
        <!-- Checkout Section -->
        <section id="shop-section" class="sq-checkout-section">
            <div class="container sq-checkout-container">
                @if ($errors->any())
                    <div class="sq-checkout-error-summary" role="alert" aria-live="assertive">
                        <span class="sq-checkout-error-icon" aria-hidden="true">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" focusable="false">
                                <circle cx="12" cy="12" r="10"></circle>
                                <line x1="12" y1="8" x2="12" y2="12"></line>
                                <line x1="12" y1="16" x2="12.01" y2="16"></line>
                            </svg>
                        </span>
                        <div class="sq-checkout-error-body">
                            <ul class="sq-checkout-error-list">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                @endif

                <form
                    id="checkout-form"
                    action="{{route('web.invoice.url')}}"
                    method="POST"
                    class="sq-checkout-form"
                    @submit="handleSubmit($event)"
                >
                    @csrf
                    <div class="sq-checkout-grid">
                        <!-- Main Column: Customer Details, Shipping Method, Notes -->
                        <div class="sq-checkout-main">
                            <!-- Card 1: Billing & Delivery Details -->
                            <section class="sq-checkout-card" aria-labelledby="sq-billing-heading">
                                <h2 id="sq-billing-heading" class="sq-checkout-card-title">{{__('web.billing_details')}}</h2>

                                <div class="sq-form-grid">
                                    <!-- First Name -->
                                    <div class="sq-field">
                                        <label for="fname" class="sq-field-label">
                                            {{__('web.first_name')}}
                                            <span class="sq-required" aria-hidden="true">*</span>
                                        </label>
                                        <input
                                            v-model="data.fname"
                                            id="fname"
                                            class="form-control sq-input @error('fname') is-invalid @enderror"
                                            name="fname"
                                            type="text"
                                            autocomplete="given-name"
                                            placeholder="{{__('web.first_name')}}"
                                            @error('fname') aria-invalid="true" aria-describedby="fname-error" @enderror
                                            required
                                        />
                                        @error('fname')
                                            <p id="fname-error" class="sq-field-error">{{ $message }}</p>
                                        @enderror
                                    </div>

                                    <!-- Last Name -->
                                    <div class="sq-field">
                                        <label for="lname" class="sq-field-label">
                                            {{__('web.last_name')}}
                                            <span class="sq-required" aria-hidden="true">*</span>
                                        </label>
                                        <input
                                            v-model="data.lname"
                                            id="lname"
                                            class="form-control sq-input @error('lname') is-invalid @enderror"
                                            name="lname"
                                            type="text"
                                            autocomplete="family-name"
                                            placeholder="{{__('web.last_name')}}"
                                            @error('lname') aria-invalid="true" aria-describedby="lname-error" @enderror
                                            required
                                        />
                                        @error('lname')
                                            <p id="lname-error" class="sq-field-error">{{ $message }}</p>
                                        @enderror
                                    </div>

                                    <!-- Company (optional) -->
                                    <div class="sq-field is-full">
                                        <label for="company" class="sq-field-label">{{__('web.company_optional')}}</label>
                                        <input
                                            v-model="data.company"
                                            id="company"
                                            class="form-control sq-input @error('company') is-invalid @enderror"
                                            name="company"
                                            type="text"
                                            autocomplete="organization"
                                            placeholder="{{__('web.company_optional')}}"
                                            @error('company') aria-invalid="true" aria-describedby="company-error" @enderror
                                        />
                                        @error('company')
                                            <p id="company-error" class="sq-field-error">{{ $message }}</p>
                                        @enderror
                                    </div>

                                    <!-- Country -->
                                    <div class="sq-field">
                                        <label for="country" class="sq-field-label">
                                            {{__('web.select_country')}}
                                            <span class="sq-required" aria-hidden="true">*</span>
                                        </label>
                                        <select
                                            v-model="data.country_id"
                                            id="country"
                                            class="form-control sq-select @error('country_id') is-invalid @enderror"
                                            name="country_id"
                                            autocomplete="country-name"
                                            @error('country_id') aria-invalid="true" aria-describedby="country-error" @enderror
                                            required
                                        >
                                            @foreach ($countries as $country)
                                                <option value="{{$country->id}}">{{$country->name}}</option>
                                            @endforeach
                                        </select>
                                        @error('country_id')
                                            <p id="country-error" class="sq-field-error">{{ $message }}</p>
                                        @enderror
                                    </div>

                                    <!-- Town / City -->
                                    <div class="sq-field">
                                        <label for="city" class="sq-field-label">
                                            {{__('web.town_city')}}
                                            <span class="sq-required" aria-hidden="true">*</span>
                                        </label>
                                        <input
                                            v-model="data.city"
                                            id="city"
                                            class="form-control sq-input @error('city') is-invalid @enderror"
                                            name="city"
                                            type="text"
                                            autocomplete="address-level2"
                                            placeholder="{{__('web.town_city')}}"
                                            @error('city') aria-invalid="true" aria-describedby="city-error" @enderror
                                            required
                                        />
                                        @error('city')
                                            <p id="city-error" class="sq-field-error">{{ $message }}</p>
                                        @enderror
                                    </div>

                                    <!-- Street Address -->
                                    <div class="sq-field is-full">
                                        <label for="address1" class="sq-field-label">
                                            {{__('web.street_address')}}
                                            <span class="sq-required" aria-hidden="true">*</span>
                                        </label>
                                        <div class="sq-address-stack">
                                            <input
                                                v-model="data.address_1"
                                                id="address1"
                                                class="form-control sq-input @error('address_1') is-invalid @enderror"
                                                name="address_1"
                                                type="text"
                                                autocomplete="address-line1"
                                                placeholder="{{__('web.house_street')}}"
                                                @error('address_1') aria-invalid="true" aria-describedby="address1-error" @enderror
                                                required
                                            />
                                            @error('address_1')
                                                <p id="address1-error" class="sq-field-error">{{ $message }}</p>
                                            @enderror
                                            <input
                                                v-model="data.address_2"
                                                id="address2"
                                                class="form-control sq-input @error('address_2') is-invalid @enderror"
                                                name="address_2"
                                                type="text"
                                                autocomplete="address-line2"
                                                placeholder="{{__('web.apartment_optional')}}"
                                                aria-label="{{__('web.apartment_optional')}}"
                                                @error('address_2') aria-invalid="true" aria-describedby="address2-error" @enderror
                                            />
                                            @error('address_2')
                                                <p id="address2-error" class="sq-field-error">{{ $message }}</p>
                                            @enderror
                                        </div>
                                    </div>

                                    <!-- Postcode / ZIP -->
                                    <div class="sq-field">
                                        <label for="pincode" class="sq-field-label">
                                            {{__('web.postcode')}}
                                            <span class="sq-required" aria-hidden="true">*</span>
                                        </label>
                                        <input
                                            v-model="data.postcode"
                                            id="pincode"
                                            class="form-control sq-input @error('postcode') is-invalid @enderror"
                                            name="postcode"
                                            type="text"
                                            inputmode="numeric"
                                            autocomplete="postal-code"
                                            placeholder="{{__('web.postcode')}}"
                                            @error('postcode') aria-invalid="true" aria-describedby="postcode-error" @enderror
                                            required
                                        />
                                        @error('postcode')
                                            <p id="postcode-error" class="sq-field-error">{{ $message }}</p>
                                        @enderror
                                    </div>

                                    <!-- Phone -->
                                    <div class="sq-field">
                                        <label for="phone" class="sq-field-label">
                                            {{__('web.phone')}}
                                            <span class="sq-required" aria-hidden="true">*</span>
                                        </label>
                                        <input
                                            v-model="data.phone"
                                            id="phone"
                                            class="form-control sq-input @error('phone') is-invalid @enderror"
                                            name="phone"
                                            type="tel"
                                            inputmode="tel"
                                            autocomplete="tel"
                                            placeholder="{{__('web.phone')}}"
                                            @error('phone') aria-invalid="true" aria-describedby="phone-error" @enderror
                                            required
                                        />
                                        @error('phone')
                                            <p id="phone-error" class="sq-field-error">{{ $message }}</p>
                                        @enderror
                                    </div>

                                    <!-- Email -->
                                    <div class="sq-field is-full">
                                        <label for="email" class="sq-field-label">
                                            {{__('web.email')}}
                                            <span class="sq-required" aria-hidden="true">*</span>
                                        </label>
                                        <input
                                            v-model="data.email"
                                            id="email"
                                            class="form-control sq-input @error('email') is-invalid @enderror"
                                            name="email"
                                            type="email"
                                            autocomplete="email"
                                            placeholder="{{__('web.email')}}"
                                            @error('email') aria-invalid="true" aria-describedby="email-error" @enderror
                                            required
                                        />
                                        @error('email')
                                            <p id="email-error" class="sq-field-error">{{ $message }}</p>
                                        @enderror
                                    </div>
                                </div>
                            </section>

                            <!-- Card 2: Shipping Method -->
                            <section class="sq-checkout-card" aria-labelledby="sq-shipping-heading">
                                <h2 id="sq-shipping-heading" class="sq-checkout-card-title">{{__('web.shipping')}}</h2>

                                <div class="sq-shipping-list" role="radiogroup" aria-labelledby="sq-shipping-heading">
                                    <label
                                        v-for="shipping_method in shipping_methods"
                                        :key="shipping_method.id"
                                        :for="'customRadio' + shipping_method.id"
                                        class="sq-shipping-card @error('shipping_method_id') is-invalid @enderror"
                                        :class="{ 'is-selected': String(data.shipping_method_id) === String(shipping_method.id) }"
                                    >
                                        <input
                                            v-model="data.shipping_method_id"
                                            :value="String(shipping_method.id)"
                                            type="radio"
                                            :id="'customRadio' + shipping_method.id"
                                            name="shipping_method_id"
                                            class="sq-shipping-radio"
                                            required
                                        />
                                        <span class="sq-shipping-lead">
                                            <span class="sq-shipping-indicator" aria-hidden="true"></span>
                                            <span class="sq-shipping-name">@{{ shipping_method.name }}</span>
                                        </span>
                                        <span class="sq-shipping-cost">
                                            <span class="shop-Price-currencySymbol">{{__('web.currency')}}</span>
                                            <span>@{{ formatFils(shipping_method.cost_fils) }}</span>
                                        </span>
                                    </label>
                                </div>
                                @error('shipping_method_id')
                                    <p id="shipping-error" class="sq-field-error mt-2">{{ $message }}</p>
                                @enderror
                            </section>

                            <!-- Card 3: Additional Information / Order Notes -->
                            <section class="sq-checkout-card" aria-labelledby="sq-notes-heading">
                                <h2 id="sq-notes-heading" class="sq-checkout-card-title">{{__('web.additional_info')}}</h2>

                                <div class="sq-field">
                                    <label for="message" class="sq-field-label">{{__('web.order_notes')}}</label>
                                    <textarea
                                        v-model="data.notes"
                                        id="message"
                                        class="form-control sq-textarea @error('notes') is-invalid @enderror"
                                        rows="3"
                                        name="notes"
                                        placeholder="{{__('web.order_notes_placeholder')}}"
                                        @error('notes') aria-invalid="true" aria-describedby="notes-error" @enderror
                                    ></textarea>
                                    @error('notes')
                                        <p id="notes-error" class="sq-field-error">{{ $message }}</p>
                                    @enderror
                                </div>
                            </section>
                        </div>

                        <!-- Adjacent Sticky Sidebar: Order Summary (Phase 06 Visual Language) -->
                        <aside id="order_review" class="sq-checkout-summary-card" aria-labelledby="sq-order-summary-heading">
                            <h2 id="sq-order-summary-heading" class="sq-checkout-summary-title">{{__('web.your_order')}}</h2>

                            <div class="sq-checkout-summary-rows">
                                <!-- Per-item breakdown -->
                                <div class="sq-checkout-summary-items">
                                    <div
                                        class="sq-checkout-summary-item"
                                        v-for="item in cart"
                                        :key="'summary-' + (item.id || item.product_id)"
                                    >
                                        <span class="sq-checkout-summary-item-name">
                                            <span class="sq-checkout-summary-item-label">@{{ item.name }} <span class="sq-checkout-summary-item-qty">&times; @{{ item.qty }}</span></span>
                                        </span>
                                        <span class="sq-checkout-summary-item-prices" v-if="item.discount > 0 && item.original_line_fils > item.final_line_fils">
                                            <span class="sq-checkout-summary-strike">
                                                <span class="shop-Price-currencySymbol">{{__('web.currency')}}</span>@{{ formatFils(item.original_line_fils) }}
                                            </span>
                                            <span class="sq-checkout-summary-item-price">
                                                <span class="shop-Price-currencySymbol">{{__('web.currency')}}</span>@{{ formatFils(item.final_line_fils) }}
                                            </span>
                                        </span>
                                        <span class="sq-checkout-summary-item-prices" v-else>
                                            <span class="sq-checkout-summary-item-price">
                                                <span class="shop-Price-currencySymbol">{{__('web.currency')}}</span>@{{ formatFils(item.final_line_fils) }}
                                            </span>
                                        </span>
                                    </div>
                                </div>

                                <div class="sq-checkout-summary-divider" role="separator"></div>

                                <div class="sq-checkout-summary-row">
                                    <span class="sq-checkout-summary-label">{{__('web.subtotal')}}</span>
                                    <span class="sq-checkout-summary-val">
                                        <span class="shop-Price-currencySymbol">{{__('web.currency')}}</span>@{{ formatFils(serverDiscountedSubtotalFils) }}
                                    </span>
                                </div>

                                <div class="sq-checkout-summary-row" v-if="selectedShippingMethod">
                                    <span class="sq-checkout-summary-label">{{__('web.shipping')}}</span>
                                    <span class="sq-checkout-summary-val">
                                        <span class="shop-Price-currencySymbol">{{__('web.currency')}}</span>@{{ formatFils(shippingCostFils) }}
                                    </span>
                                </div>

                                <div class="sq-checkout-summary-divider" role="separator"></div>

                                <div class="sq-checkout-summary-row is-total">
                                    <span class="sq-checkout-summary-label">{{__('web.total')}}</span>
                                    <span class="sq-checkout-summary-total-prices">
                                        <span class="sq-checkout-summary-strike" v-if="discountSavingsFils > 0">
                                            <span class="shop-Price-currencySymbol">{{__('web.currency')}}</span>@{{ formatFils(originalTotalFils) }}
                                        </span>
                                        <strong class="sq-checkout-summary-val">
                                            <span class="shop-Price-currencySymbol">{{__('web.currency')}}</span>@{{ formatFils(payableTotalFils) }}
                                        </strong>
                                    </span>
                                </div>
                            </div>

                            <!-- Soft Green Savings Banner (Phase 06 Approved Style) -->
                            <div class="sq-checkout-savings-banner" v-if="discountSavingsFils > 0" role="status">
                                <span class="sq-checkout-savings-icon" aria-hidden="true">
                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                                        <path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"></path>
                                        <line x1="7" y1="7" x2="7.01" y2="7"></line>
                                    </svg>
                                </span>
                                <span>@{{ savingsPrefix }}<strong class="sq-checkout-savings-amount"><span class="shop-Price-currencySymbol">{{__('web.currency')}}</span>@{{ formatFils(discountSavingsFils) }}</strong>@{{ savingsSuffix }}</span>
                            </div>

                            <div class="shop-checkout-payment sq-checkout-summary-actions">
                                <button
                                    type="submit"
                                    class="btn btn-default alt sq-checkout-submit-btn"
                                    :class="{ 'is-loading': submitting }"
                                    :disabled="submitting"
                                    :aria-busy="submitting ? 'true' : 'false'"
                                >
                                    <span class="sq-checkout-spinner" v-if="submitting" aria-hidden="true"></span>
                                    <span>{{__('web.place_order')}}</span>
                                </button>

                                <a href="{{route('web.cart.index')}}" class="sq-checkout-back-btn">
                                    <i class="bi {{ $isRtl ? 'bi-arrow-right' : 'bi-arrow-left' }}" aria-hidden="true"></i>
                                    <span>{{__('web.cart')}}</span>
                                </a>
                            </div>
                        </aside>
                    </div>
                </form>
            </div>
        </section>
        <!-- Checkout Section Ends -->

        <!-- Get a Quote Section -->
        <section id="get-quote-section" class="get-quote-section bg-theme pad-none pad-tb-md-none relative o-visible index-1">
            <div class="container">
                <div class="pad-top-35 pad-bottom-30 pe-2 pe-lg-0 ps-lg-0 ps-2">
                    <div class="row">
                        <div class="col-md-12">
                            <h3 class="get-quote text-center text-uppercase">{{__('web.get_quote')}}
                                <a class="btn-link" href="{{route('web.contact')}}">
                                    {{__('web.contact')}}
                                </a>
                            </h3>
                        </div>
                    </div>
                    <div class="move-top page-scroll">
                        <a href="#page" aria-label="{{ __('web.back_to_top') }}">
                            <i class="bi bi-arrow-up" aria-hidden="true"></i>
                        </a>
                    </div>
                </div>
            </div>
        </section>
        <!-- Get a Quote Section End -->
    </div>
</div>
@endsection
