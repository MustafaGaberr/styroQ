@extends('web.layouts.app')

@section('title', config('app.name').' | '.__('web.cart'))

@section('css')
<link href="https://cdn.jsdelivr.net/npm/sweetalert2@11.14.5/dist/sweetalert2.min.css" rel="stylesheet">
<link rel="stylesheet" href="{{asset('web_assets/css/phase06-shopping-cart.css?v=03')}}" />
<style>
    .product-quantity input[type="number"],
    .product-quantity input[type="number"]:hover,
    .product-quantity input[type="number"]:focus,
    .cart-qty-input[type="number"],
    .cart-qty-input[type="number"]:hover,
    .cart-qty-input[type="number"]:focus {
        -moz-appearance: textfield !important;
        -webkit-appearance: none !important;
        appearance: textfield !important;
    }
    .product-quantity input[type="number"]::-webkit-outer-spin-button,
    .product-quantity input[type="number"]::-webkit-inner-spin-button,
    .product-quantity input[type="number"]:hover::-webkit-outer-spin-button,
    .product-quantity input[type="number"]:hover::-webkit-inner-spin-button,
    .product-quantity input[type="number"]:focus::-webkit-outer-spin-button,
    .product-quantity input[type="number"]:focus::-webkit-inner-spin-button,
    .cart-qty-input[type="number"]::-webkit-outer-spin-button,
    .cart-qty-input[type="number"]::-webkit-inner-spin-button {
        -webkit-appearance: none !important;
        appearance: none !important;
        margin: 0 !important;
        display: none !important;
    }
</style>
@endsection

@section('js')
<script src="https://cdn.jsdelivr.net/npm/vue@3.5.13/dist/vue.global.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/axios/1.7.8/axios.min.js" integrity="sha512-v8+bPcpk4Sj7CKB11+gK/FnsbgQ15jTwZamnBf/xDmiQDcgOIYufBo6Acu1y30vrk8gg5su4x0CG3zfPaq5Fcg==" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.14.5/dist/sweetalert2.all.min.js"></script>
@if(session('success_message'))
<script type="text/javascript">
    document.addEventListener('DOMContentLoaded', function () {
        if (window.styroqToast) {
            window.styroqToast.success(@json(session('success_message')), {
                title: @json(__('web.thank_you')),
                duration: 3800
            });
        } else if (typeof Swal !== 'undefined') {
            Swal.fire({
                icon: 'success',
                title: "{{__('web.thank_you')}}",
                text: "{{session('success_message')}}",
            });
        }
    });
</script>
@endif

@if($errors->has('payment'))
<script type="text/javascript">
    document.addEventListener('DOMContentLoaded', function () {
        if (window.styroqToast) {
            window.styroqToast.error(@json($errors->first('payment')), {
                id: 'payment-error',
                duration: 5000
            });
        }
    });
</script>
@endif

@php
    $initialSubtotal = round(collect($products)->sum(fn ($item) => (float) $item->price * (int) $item->qty), 3);
    $initialTotal = round(collect($products)->sum(fn ($item) => (float) $item->final_price * (int) $item->qty), 3);
@endphp

<script>
    const { createApp } = Vue;
    const csrfToken = "{{ csrf_token() }}";
    const cartDestroyBaseUrl = "{{ route('web.cart.index') }}";
    const cartUpdateUrl = "{{ route('web.cart_update') }}";
    const checkoutUrl = "{{ route('web.checkout') }}";
    const shopProductBaseUrl = "{{ route('web.shop') }}";
    const shopImageBaseUrl = "{{ asset(env('STORAGE_PATH').'/images/shop') }}";
    const initialCart = @json($products);
    const initialServerSubtotal = @json($initialSubtotal);
    const initialServerTotal = @json($initialTotal);
    const isRtlLocale = @json(app()->getLocale() === 'ar');
    const qtyLabel = @json(__('web.quantity'));
    const loadingLabel = @json(__('web.loading'));
    const doneLabel = @json(__('web.done'));
    const savingsTemplate = @json(__('web.cart_savings', ['amount' => '__AMOUNT__']));
    const [savingsPrefix = '', savingsSuffix = ''] = String(savingsTemplate).split('__AMOUNT__');

    createApp({
        data() {
            return {
                cart: JSON.parse(JSON.stringify(initialCart)), // Desired displayed state
                confirmedCart: JSON.parse(JSON.stringify(initialCart)), // Last confirmed server state
                qtyLabel: qtyLabel,
                savingsPrefix: savingsPrefix,
                savingsSuffix: savingsSuffix,
                serverSubtotal: Number(initialServerSubtotal) || 0,
                serverTotal: Number(initialServerTotal) || 0,
                desiredRevision: 0,
                syncedRevision: 0,
                pendingRemovals: [],
                busy: false,
                flushing: false,
                checkoutPending: false,
                lastSyncFailed: false,
                lastErrorMessage: '',
                syncSuccessVisible: false,
                syncSuccessTimer: null,
                loadingToastActive: false,
                saveTimer: null,
                syncLoopPromise: null
            };
        },
        computed: {
            isSynced() {
                return !this.busy && !this.lastSyncFailed && this.pendingRemovals.length === 0 && this.syncedRevision >= this.desiredRevision;
            },
            subtotal() {
                if (this.isSynced) {
                    return Number(this.serverSubtotal) || 0;
                }
                return this.cart.reduce((sum, item) => sum + Number(item.price) * this.safeDisplayQty(item.qty), 0);
            },
            total() {
                if (this.isSynced) {
                    return Number(this.serverTotal) || 0;
                }
                return this.cart.reduce((sum, item) => sum + Number(item.final_price) * this.safeDisplayQty(item.qty), 0);
            },
            discountSavings() {
                return Math.max(0, this.subtotal - this.total);
            }
        },
        methods: {
            formatMoney(val) {
                const num = Number(val);
                return Number.isFinite(num) ? num.toFixed(3) : '0.000';
            },
            productUrl(productId) {
                return `${shopProductBaseUrl}/${encodeURIComponent(String(productId))}`;
            },
            imageUrl(image) {
                return `${shopImageBaseUrl}/${image}`;
            },
            normalizeQty(val) {
                const parsed = parseInt(val, 10);
                if (!Number.isFinite(parsed) || parsed < 1) {
                    return 1;
                }
                return Math.min(2147483647, parsed);
            },
            safeDisplayQty(val) {
                if (val === '' || val === null || typeof val === 'undefined') {
                    return 0;
                }
                return this.normalizeQty(val);
            },
            desiredCartCount() {
                return this.cart.reduce((sum, item) => sum + this.normalizeQty(item.qty), 0);
            },
            syncHeaderCount(count) {
                if (typeof window.updateHeaderCartCount === 'function' && typeof count !== 'undefined') {
                    window.updateHeaderCartCount(count);
                }
            },
            showSyncLoadingToast() {
                if (window.styroqToast) {
                    this.loadingToastActive = true;
                    window.styroqToast.loading(loadingLabel, { id: 'cart-sync' });
                }
            },
            dismissSyncLoadingToast() {
                if (this.loadingToastActive && window.styroqToast) {
                    window.styroqToast.dismiss('cart-sync');
                }
                this.loadingToastActive = false;
            },
            flashSyncSuccess() {
                if (this.syncSuccessTimer) {
                    clearTimeout(this.syncSuccessTimer);
                    this.syncSuccessTimer = null;
                }
                this.loadingToastActive = false;
                if (window.styroqToast) {
                    window.styroqToast.success(doneLabel, { id: 'cart-sync', duration: 2000 });
                    return;
                }
                this.syncSuccessVisible = true;
                this.syncSuccessTimer = setTimeout(() => {
                    this.syncSuccessVisible = false;
                    this.syncSuccessTimer = null;
                }, 1800);
            },
            extractErrorMessage(error, fallbackEn, fallbackAr) {
                const errors = error?.response?.data?.errors;
                if (errors && typeof errors === 'object') {
                    const firstKey = Object.keys(errors)[0];
                    if (firstKey && Array.isArray(errors[firstKey]) && errors[firstKey][0]) {
                        return String(errors[firstKey][0]);
                    }
                }
                return isRtlLocale ? fallbackAr : fallbackEn;
            },
            matchesConfirmedState(payload) {
                if (payload.length !== this.confirmedCart.length) {
                    return false;
                }
                const confirmedMap = new Map();
                this.confirmedCart.forEach(entry => {
                    confirmedMap.set(Number(entry.product_id), this.normalizeQty(entry.qty));
                });
                return payload.every(entry => {
                    const pid = Number(entry.product_id);
                    return confirmedMap.has(pid) && confirmedMap.get(pid) === this.normalizeQty(entry.qty);
                });
            },
            showCartError(messageEn, messageAr, overrideMessage = '') {
                const text = overrideMessage || (isRtlLocale ? messageAr : messageEn);
                this.lastErrorMessage = text;
                this.syncSuccessVisible = false;
                this.loadingToastActive = false;
                if (window.styroqToast) {
                    window.styroqToast.error(text, {
                        id: 'cart-sync',
                        title: isRtlLocale ? 'خطأ' : 'Error',
                        duration: 4500
                    });
                    return;
                }
                Swal.fire({
                    icon: 'error',
                    title: isRtlLocale ? 'خطأ' : 'Error',
                    text: text,
                });
            },
            changeQty(item, delta) {
                const currentQty = this.normalizeQty(item.qty);
                const nextQty = Math.min(2147483647, Math.max(1, currentQty + delta));
                if (nextQty === currentQty) {
                    return;
                }
                item.qty = nextQty;
                this.desiredRevision += 1;
                this.lastSyncFailed = false;
                this.lastErrorMessage = '';
                this.syncSuccessVisible = false;
                this.syncHeaderCount(this.desiredCartCount());
                this.schedulePersist(180);
            },
            onQuantityTyping(item) {
                if (item.qty === '' || item.qty === null || typeof item.qty === 'undefined') {
                    return;
                }
                const parsed = parseInt(item.qty, 10);
                if (!Number.isFinite(parsed) || parsed < 1) {
                    return;
                }
                this.desiredRevision += 1;
                this.lastSyncFailed = false;
                this.lastErrorMessage = '';
                this.syncSuccessVisible = false;
                this.syncHeaderCount(this.desiredCartCount());
                this.schedulePersist(250);
            },
            onQuantityInput(item) {
                item.qty = this.normalizeQty(item.qty);
                this.desiredRevision += 1;
                this.lastSyncFailed = false;
                this.lastErrorMessage = '';
                this.syncSuccessVisible = false;
                this.syncHeaderCount(this.desiredCartCount());
                if (this.saveTimer) {
                    clearTimeout(this.saveTimer);
                    this.saveTimer = null;
                }
                this.ensureSyncLoop();
            },
            schedulePersist(delay = 180) {
                if (this.saveTimer) {
                    clearTimeout(this.saveTimer);
                }
                this.saveTimer = setTimeout(() => {
                    this.saveTimer = null;
                    this.ensureSyncLoop();
                }, delay);
            },
            applyServerSnapshot(data, requestRevision, isFullQuantitySync = true) {
                if (Array.isArray(data?.products)) {
                    this.confirmedCart = JSON.parse(JSON.stringify(data.products));
                }
                if (typeof data?.subtotal !== 'undefined' && Number.isFinite(Number(data.subtotal))) {
                    this.serverSubtotal = Number(data.subtotal);
                }
                if (typeof data?.total !== 'undefined' && Number.isFinite(Number(data.total))) {
                    this.serverTotal = Number(data.total);
                }

                // Refresh server-assigned metadata (including fresh cart row id) on matching products.
                const confirmedByProduct = new Map();
                this.confirmedCart.forEach(entry => {
                    confirmedByProduct.set(Number(entry.product_id), entry);
                });

                const canReplaceCart = isFullQuantitySync
                    && this.desiredRevision === requestRevision
                    && this.pendingRemovals.length === 0;

                if (canReplaceCart) {
                    this.cart = JSON.parse(JSON.stringify(this.confirmedCart));
                    this.syncedRevision = requestRevision;
                    this.syncHeaderCount(typeof data?.cart_count !== 'undefined' ? data.cart_count : this.desiredCartCount());
                    if (this.cart.length === 0) {
                        this.serverSubtotal = 0;
                        this.serverTotal = 0;
                        this.syncHeaderCount(0);
                    } else {
                        this.flashSyncSuccess();
                    }
                    return;
                }

                // Never overwrite newer user quantities or re-add pending removals.
                this.cart.forEach(item => {
                    const serverEntry = confirmedByProduct.get(Number(item.product_id));
                    if (serverEntry) {
                        item.id = serverEntry.id;
                        item.price = serverEntry.price;
                        item.discount = serverEntry.discount;
                        item.final_price = serverEntry.final_price;
                        item.name = serverEntry.name;
                        item.image = serverEntry.image;
                    }
                });

                if (this.cart.length === 0 && this.pendingRemovals.length === 0) {
                    this.confirmedCart = [];
                    this.serverSubtotal = 0;
                    this.serverTotal = 0;
                    this.syncedRevision = requestRevision;
                    this.syncHeaderCount(0);
                    this.flashSyncSuccess();
                    return;
                }

                if (!isFullQuantitySync && this.pendingRemovals.length === 0 && this.syncedRevision < requestRevision) {
                    const currentPayload = this.cart.map(entry => ({
                        product_id: entry.product_id,
                        qty: this.normalizeQty(entry.qty),
                    }));
                    if (this.matchesConfirmedState(currentPayload)) {
                        this.syncedRevision = requestRevision;
                        this.flashSyncSuccess();
                    }
                }

                this.syncHeaderCount(this.desiredCartCount());
            },
            ensureSyncLoop() {
                if (this.syncLoopPromise) {
                    return this.syncLoopPromise;
                }

                const loop = async () => {
                    this.busy = true;
                    let consecutiveErrors = 0;

                    try {
                        while (this.pendingRemovals.length > 0 || this.syncedRevision < this.desiredRevision) {
                            // Branch 1: Process pending removals first using fresh confirmed row IDs.
                            if (this.pendingRemovals.length > 0) {
                                const productId = Number(this.pendingRemovals[0]);
                                const confirmedEntry = this.confirmedCart.find(entry => Number(entry.product_id) === productId);
                                if (!confirmedEntry || !confirmedEntry.id) {
                                    this.pendingRemovals.shift();
                                    continue;
                                }

                                const rev = this.desiredRevision;
                                const payload = new URLSearchParams();
                                payload.append('_method', 'DELETE');
                                payload.append('_token', csrfToken);

                                try {
                                    this.showSyncLoadingToast();
                                    const response = await axios.post(`${cartDestroyBaseUrl}/${confirmedEntry.id}`, payload, {
                                        headers: {
                                            'X-CSRF-TOKEN': csrfToken,
                                            'Accept': 'application/json',
                                        },
                                    });
                                    this.pendingRemovals.shift();
                                    consecutiveErrors = 0;
                                    this.lastSyncFailed = false;
                                    this.lastErrorMessage = '';
                                    this.applyServerSnapshot(response.data, rev, false);
                                } catch (error) {
                                    console.error("Error removing cart item:", error);
                                    this.pendingRemovals.shift();
                                    this.lastSyncFailed = true;
                                    consecutiveErrors += 1;

                                    // Restore only the failed removal item; preserve pending quantities on other products.
                                    const existsInCart = this.cart.some(entry => Number(entry.product_id) === productId);
                                    if (!existsInCart) {
                                        this.cart.push(JSON.parse(JSON.stringify(confirmedEntry)));
                                    }
                                    this.syncHeaderCount(this.desiredCartCount());
                                    const msg = this.extractErrorMessage(
                                        error,
                                        'Unable to remove item from cart. Please try again.',
                                        'تعذر حذف المنتج من السلة. يرجى المحاولة مرة أخرى.'
                                    );
                                    this.showCartError(
                                        'Unable to remove item from cart. Please try again.',
                                        'تعذر حذف المنتج من السلة. يرجى المحاولة مرة أخرى.',
                                        msg
                                    );
                                    if (this.pendingRemovals.length === 0 && this.desiredRevision <= rev) {
                                        break;
                                    }
                                }
                                continue;
                            }

                            // Branch 2: If a debounce timer is active (rapid clicks while in flight), coalesce before sending.
                            if (this.saveTimer && !this.flushing) {
                                break;
                            }

                            const rev = this.desiredRevision;
                            const productsPayload = this.cart.map(item => ({
                                product_id: item.product_id,
                                qty: this.normalizeQty(item.qty),
                            }));

                            if (this.matchesConfirmedState(productsPayload)) {
                                this.syncedRevision = rev;
                                this.lastSyncFailed = false;
                                this.lastErrorMessage = '';
                                this.syncHeaderCount(this.desiredCartCount());
                                continue;
                            }

                            try {
                                this.showSyncLoadingToast();
                                const response = await axios.post(cartUpdateUrl, {
                                    _token: csrfToken,
                                    products: productsPayload,
                                }, {
                                    headers: {
                                        'X-CSRF-TOKEN': csrfToken,
                                        'Accept': 'application/json',
                                    },
                                });
                                consecutiveErrors = 0;
                                this.lastSyncFailed = false;
                                this.lastErrorMessage = '';
                                this.applyServerSnapshot(response.data, rev, true);
                            } catch (error) {
                                console.error("خطأ في تحديث الكمية:", error);
                                this.lastSyncFailed = true;
                                consecutiveErrors += 1;

                                // Never silently lose newer user changes made while the failed request was pending.
                                if (this.desiredRevision > rev && consecutiveErrors <= 1) {
                                    continue;
                                }

                                if (this.desiredRevision === rev) {
                                    this.cart = JSON.parse(JSON.stringify(this.confirmedCart));
                                }
                                this.syncHeaderCount(this.desiredCartCount());
                                const msg = this.extractErrorMessage(
                                    error,
                                    'Unable to update cart. Please try again.',
                                    'تعذر تحديث السلة. يرجى المحاولة مرة أخرى.'
                                );
                                this.showCartError(
                                    'Unable to update cart. Please try again.',
                                    'تعذر تحديث السلة. يرجى المحاولة مرة أخرى.',
                                    msg
                                );
                                break;
                            }
                        }
                    } finally {
                        this.busy = false;
                        if (this.loadingToastActive) {
                            this.dismissSyncLoadingToast();
                        }
                    }
                };

                const promise = loop();
                this.syncLoopPromise = promise;
                promise.finally(() => {
                    if (this.syncLoopPromise === promise) {
                        this.syncLoopPromise = null;
                    }
                    // If a timer didn't fire while we were exiting and new work exists (and no failure), resume.
                    if (!this.lastSyncFailed && !this.saveTimer && (this.pendingRemovals.length > 0 || this.syncedRevision < this.desiredRevision)) {
                        this.ensureSyncLoop();
                    }
                });
                return promise;
            },
            removeItem(item, index) {
                if (!item || (!item.id && !item.product_id)) {
                    return;
                }
                const productId = Number(item.product_id);
                if (!Number.isFinite(productId) || productId <= 0) {
                    return;
                }

                const existingIndex = this.cart.findIndex(entry => Number(entry.product_id) === productId);
                if (existingIndex !== -1) {
                    this.cart.splice(existingIndex, 1);
                }
                if (!this.pendingRemovals.includes(productId)) {
                    this.pendingRemovals.push(productId);
                }

                this.desiredRevision += 1;
                this.lastSyncFailed = false;
                this.lastErrorMessage = '';
                this.syncSuccessVisible = false;
                this.syncHeaderCount(this.desiredCartCount());

                if (this.saveTimer) {
                    clearTimeout(this.saveTimer);
                    this.saveTimer = null;
                }
                this.ensureSyncLoop();
            },
            async flushSync() {
                this.flushing = true;
                try {
                    if (this.saveTimer) {
                        clearTimeout(this.saveTimer);
                        this.saveTimer = null;
                    }

                    const payload = this.cart.map(item => ({
                        product_id: item.product_id,
                        qty: this.normalizeQty(item.qty),
                    }));
                    if (this.lastSyncFailed && !this.matchesConfirmedState(payload)) {
                        this.lastSyncFailed = false;
                        this.lastErrorMessage = '';
                        this.desiredRevision += 1;
                    }

                    while (this.syncLoopPromise || this.pendingRemovals.length > 0 || (!this.lastSyncFailed && this.syncedRevision < this.desiredRevision)) {
                        if (this.saveTimer) {
                            clearTimeout(this.saveTimer);
                            this.saveTimer = null;
                        }
                        await this.ensureSyncLoop();
                        if (this.lastSyncFailed) {
                            break;
                        }
                    }

                    return !this.lastSyncFailed && this.pendingRemovals.length === 0 && this.syncedRevision >= this.desiredRevision;
                } finally {
                    this.flushing = false;
                }
            },
            async proceedToCheckout() {
                if (this.checkoutPending) {
                    return;
                }
                this.checkoutPending = true;
                try {
                    this.cart.forEach(item => {
                        item.qty = this.normalizeQty(item.qty);
                    });
                    const ok = await this.flushSync();
                    if (ok && this.cart.length > 0) {
                        window.location.href = checkoutUrl;
                    }
                } finally {
                    this.checkoutPending = false;
                }
            }
        },
    }).mount('#cart-app');
</script>
@endsection

@section('content')
@php
    $isRtl = __('web.dir') === 'rtl';
@endphp

<!-- page-header -->
<div class="page-title-wrap typo-white sq-cart-header" dir="{{__('web.dir')}}">
    <div class="page-title-wrap-inner section-bg-img" data-bg="{{asset('web_assets/images/bg/page-title-bg.jpg')}}">
        <span class="black-overlay"></span>
        <div class="container">
            <div class="row text-center">
                <div class="col-md-12">
                    <div class="page-title-inner">
                        <nav id="breadcrumb" class="breadcrumb mb-2" aria-label="Breadcrumb">
                            <a href="{{route('web.home')}}" class="theme-color">{{__('web.home')}}</a>
                            <span class="current" aria-current="page">{{__('web.cart')}}</span>
                        </nav>
                        <h1 class="page-title mb-0">{{__('web.cart')}}</h1>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<!-- page-header -->

<div class="content-wrapper pad-none sq-cart-page" id="cart-app" dir="{{__('web.dir')}}">
    <div class="content-inner">
        <!-- Shop Section -->
        <section id="shop-section" class="sq-cart-section">
            <div class="container sq-cart-container">
                @if ($errors->has('payment'))
                    <div role="alert" aria-live="assertive" style="display:flex;align-items:flex-start;gap:12px;margin-bottom:20px;padding:14px 18px;border-radius:12px;background-color:#fef2f2;border:1px solid #fecaca;color:#991b1b;font-size:14px;line-height:1.5;text-align:start;">
                        <span aria-hidden="true" style="flex:0 0 20px;width:20px;height:20px;margin-top:2px;color:#dc2626;display:inline-flex;align-items:center;justify-content:center;">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" focusable="false">
                                <circle cx="12" cy="12" r="10"></circle>
                                <line x1="12" y1="8" x2="12" y2="12"></line>
                                <line x1="12" y1="16" x2="12.01" y2="16"></line>
                            </svg>
                        </span>
                        <span>{{ $errors->first('payment') }}</span>
                    </div>
                @endif
                @if (count($products) > 0)
                    <div v-if="cart.length > 0" class="sq-cart-grid" v-cloak>
                        <!-- Cart Items Card -->
                        <div class="sq-cart-items-card">
                            <div class="sq-cart-list-head" aria-hidden="true">
                                <span>{{__('web.product')}}</span>
                                <span class="sq-cart-head-end">{{__('web.price')}}</span>
                                <span class="sq-cart-head-center">{{__('web.quantity')}}</span>
                                <span class="sq-cart-head-end">{{__('web.total')}}</span>
                                <span></span>
                            </div>

                            <div class="sq-cart-items-list" role="list">
                                <article
                                    class="sq-cart-item cart_item"
                                    :class="{ 'is-syncing': busy }"
                                    role="listitem"
                                    v-for="(item, index) in cart"
                                    :key="item.product_id"
                                >
                                    <!-- Product Thumbnail & Title -->
                                    <div class="sq-cart-cell-product">
                                        <a :href="productUrl(item.product_id)" class="sq-cart-thumb-link" :aria-label="item.name">
                                            <img :src="imageUrl(item.image)" :alt="item.name" width="84" height="84" loading="lazy">
                                        </a>
                                        <div class="sq-cart-item-info">
                                            <a :href="productUrl(item.product_id)" class="sq-cart-item-title">@{{ item.name }}</a>
                                            <span class="sq-cart-offer-tag" v-if="Number(item.discount) > 0">{{__('web.offer')}}</span>
                                        </div>
                                    </div>

                                    <!-- Unit Price -->
                                    <div class="sq-cart-cell-price">
                                        <span class="sq-cart-mobile-label">{{__('web.price')}}</span>
                                        <div class="sq-cart-price-stack" v-if="Number(item.discount) > 0">
                                            <span class="sq-cart-price-original">
                                                <span class="shop-Price-currencySymbol">{{__('web.currency')}}</span>@{{ formatMoney(item.price) }}
                                            </span>
                                            <span class="sq-cart-price-current">
                                                <span class="shop-Price-currencySymbol">{{__('web.currency')}}</span>@{{ formatMoney(item.final_price) }}
                                            </span>
                                        </div>
                                        <div class="sq-cart-price-stack" v-else>
                                            <span class="sq-cart-price-current">
                                                <span class="shop-Price-currencySymbol">{{__('web.currency')}}</span>@{{ formatMoney(item.price) }}
                                            </span>
                                        </div>
                                    </div>

                                    <!-- Quantity Controls -->
                                    <div class="sq-cart-cell-qty">
                                        <div class="product-quantity">
                                            <div class="sq-qty-stepper">
                                                <button
                                                    type="button"
                                                    class="minus"
                                                    @click.prevent="changeQty(item, -1)"
                                                    :disabled="normalizeQty(item.qty) <= 1 || checkoutPending"
                                                    aria-label="-"
                                                >&minus;</button>
                                                <input
                                                    type="number"
                                                    :id="'cart-qty-' + item.product_id"
                                                    class="form-control cart-qty-input"
                                                    v-model.number="item.qty"
                                                    @input="onQuantityTyping(item)"
                                                    @change="onQuantityInput(item)"
                                                    min="1" step="1" inputmode="numeric"
                                                    :disabled="checkoutPending"
                                                    :aria-label="item.name + ' - ' + qtyLabel"
                                                />
                                                <button
                                                    type="button"
                                                    class="plus"
                                                    @click.prevent="changeQty(item, 1)"
                                                    :disabled="normalizeQty(item.qty) >= 2147483647 || checkoutPending"
                                                    aria-label="+"
                                                >+</button>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Item Subtotal -->
                                    <div class="sq-cart-cell-subtotal">
                                        <span class="sq-cart-mobile-label">{{__('web.total')}}</span>
                                        <div class="sq-cart-price-stack" v-if="Number(item.discount) > 0">
                                            <span class="sq-cart-price-original">
                                                <span class="shop-Price-currencySymbol">{{__('web.currency')}}</span>@{{ formatMoney(safeDisplayQty(item.qty) * Number(item.price)) }}
                                            </span>
                                            <span class="sq-cart-price-current">
                                                <span class="shop-Price-currencySymbol">{{__('web.currency')}}</span>@{{ formatMoney(safeDisplayQty(item.qty) * Number(item.final_price)) }}
                                            </span>
                                        </div>
                                        <div class="sq-cart-price-stack" v-else>
                                            <span class="sq-cart-price-current">
                                                <span class="shop-Price-currencySymbol">{{__('web.currency')}}</span>@{{ formatMoney(safeDisplayQty(item.qty) * Number(item.price)) }}
                                            </span>
                                        </div>
                                    </div>

                                    <!-- Remove Action -->
                                    <div class="sq-cart-cell-remove">
                                        <a
                                            href="javascript:void(0);"
                                            @click.prevent="removeItem(item, index)"
                                            class="remove sq-cart-remove-btn"
                                            :class="{ 'is-disabled': checkoutPending }"
                                            :aria-label="item.name + ' ×'"
                                            title="×"
                                        >
                                            <i class="bi bi-trash3" aria-hidden="true"></i>
                                        </a>
                                    </div>
                                </article>
                            </div>
                        </div>
                        <!-- Cart Items Card End -->

                        <!-- Order Summary Card -->
                        <aside class="sq-cart-summary-card" aria-label="{{__('web.cart_totals')}}">
                            <h2 class="sq-cart-summary-title">{{__('web.cart_totals')}}</h2>

                            <div class="sq-cart-summary-rows" :class="{ 'is-syncing': busy }">
                                <!-- Per-item breakdown -->
                                <div class="sq-cart-summary-items">
                                    <div class="sq-cart-summary-item" v-for="item in cart" :key="'summary-' + item.product_id">
                                        <span class="sq-cart-summary-item-name">
                                            <span class="sq-cart-summary-item-label">@{{ item.name }} <span class="sq-cart-summary-item-qty">&times; @{{ safeDisplayQty(item.qty) }}</span></span>
                                        </span>
                                        <span class="sq-cart-summary-item-prices" v-if="Number(item.discount) > 0">
                                            <span class="sq-cart-summary-strike">
                                                <span class="shop-Price-currencySymbol">{{__('web.currency')}}</span>@{{ formatMoney(safeDisplayQty(item.qty) * Number(item.price)) }}
                                            </span>
                                            <span class="sq-cart-summary-item-price">
                                                <span class="shop-Price-currencySymbol">{{__('web.currency')}}</span>@{{ formatMoney(safeDisplayQty(item.qty) * Number(item.final_price)) }}
                                            </span>
                                        </span>
                                        <span class="sq-cart-summary-item-prices" v-else>
                                            <span class="sq-cart-summary-item-price">
                                                <span class="shop-Price-currencySymbol">{{__('web.currency')}}</span>@{{ formatMoney(safeDisplayQty(item.qty) * Number(item.price)) }}
                                            </span>
                                        </span>
                                    </div>
                                </div>

                                <div class="sq-cart-summary-divider" role="separator"></div>

                                <div class="sq-cart-summary-row">
                                    <span class="sq-cart-summary-label">{{__('web.subtotal')}}</span>
                                    <span class="sq-cart-summary-val">
                                        <span class="shop-Price-currencySymbol">{{__('web.currency')}}</span>@{{ formatMoney(subtotal) }}
                                    </span>
                                </div>

                                <div class="sq-cart-summary-divider" role="separator"></div>

                                <div class="sq-cart-summary-row is-total">
                                    <span class="sq-cart-summary-label">{{__('web.total')}}</span>
                                    <span class="sq-cart-summary-total-prices">
                                        <span class="sq-cart-summary-strike" v-if="discountSavings > 0.0005">
                                            <span class="shop-Price-currencySymbol">{{__('web.currency')}}</span>@{{ formatMoney(subtotal) }}
                                        </span>
                                        <strong class="sq-cart-summary-val">
                                            <span class="shop-Price-currencySymbol">{{__('web.currency')}}</span>@{{ formatMoney(total) }}
                                        </strong>
                                    </span>
                                </div>
                            </div>

                            <!-- Soft Green Savings Banner -->
                            <div class="sq-cart-savings-banner" v-if="discountSavings > 0.0005" role="status">
                                <span class="sq-cart-savings-icon" aria-hidden="true">
                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                                        <path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"></path>
                                        <line x1="7" y1="7" x2="7.01" y2="7"></line>
                                    </svg>
                                </span>
                                <span>@{{ savingsPrefix }}<strong class="sq-cart-savings-amount"><span class="shop-Price-currencySymbol">{{__('web.currency')}}</span>@{{ formatMoney(discountSavings) }}</strong>@{{ savingsSuffix }}</span>
                            </div>

                            <div class="sq-cart-summary-actions">
                                <a
                                    href="{{route('web.checkout')}}"
                                    @click.prevent="proceedToCheckout"
                                    class="btn btn-default checkout-btn sq-cart-checkout-btn"
                                    :class="{ 'is-loading': checkoutPending }"
                                    :aria-busy="checkoutPending ? 'true' : 'false'"
                                >
                                    <span class="sq-cart-spinner" v-if="checkoutPending" aria-hidden="true"></span>
                                    <span>{{__('web.checkout')}}</span>
                                    <i class="bi {{ $isRtl ? 'bi-arrow-left' : 'bi-arrow-right' }}" v-if="!checkoutPending" aria-hidden="true"></i>
                                </a>

                                <a href="{{route('web.shop')}}" class="sq-cart-continue-btn">
                                    <i class="bi {{ $isRtl ? 'bi-arrow-right' : 'bi-arrow-left' }}" aria-hidden="true"></i>
                                    <span>{{__('web.shop')}}</span>
                                </a>
                            </div>
                        </aside>
                        <!-- Order Summary Card End -->
                    </div>

                    <!-- Dynamic Empty Cart State (after removing the last item) -->
                    <div v-else class="sq-cart-empty-card" v-cloak>
                        <div class="sq-cart-empty-icon" aria-hidden="true">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                                <circle cx="9" cy="21" r="1"></circle>
                                <circle cx="20" cy="21" r="1"></circle>
                                <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path>
                            </svg>
                        </div>
                        <h2 class="sq-cart-empty-title">{{__('web.cart_empty')}}</h2>
                        <a href="{{route('web.shop')}}" class="btn btn-default sq-cart-empty-cta">
                            @include('web.partials.icon', ['name' => 'cart'])
                            <span>{{__('web.start_shopping')}}</span>
                        </a>
                    </div>
                @else
                    <!-- Server-Rendered Empty Cart State -->
                    <div class="sq-cart-empty-card">
                        <div class="sq-cart-empty-icon" aria-hidden="true">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                                <circle cx="9" cy="21" r="1"></circle>
                                <circle cx="20" cy="21" r="1"></circle>
                                <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path>
                            </svg>
                        </div>
                        <h2 class="sq-cart-empty-title">{{__('web.cart_empty')}}</h2>
                        <a href="{{route('web.shop')}}" class="btn btn-default sq-cart-empty-cta">
                            @include('web.partials.icon', ['name' => 'cart'])
                            <span>{{__('web.start_shopping')}}</span>
                        </a>
                    </div>
                @endif
            </div>
        </section>
        <!-- Shop Section Ends -->

        <!-- Get a Quote Section -->
        <section id="get-quote-section" class="get-quote-section bg-theme pad-none pad-tb-md-none relative o-visible index-1">
            <div class="container">
                <div class="pad-top-35 pad-bottom-30 pe-2 pe-lg-0 ps-lg-0 ps-2">
                    <!-- Row -->
                    <div class="row">
                        <!-- Col -->
                        <div class="col-md-12">
                            <h3 class="get-quote text-center text-uppercase">{{__('web.get_quote')}}
                                <a class="btn-link" href="{{route('web.contact')}}">
                                    {{__('web.contact')}}
                                </a>
                            </h3>
                        </div>
                        <!-- Col -->
                    </div>
                    <!-- Row -->
                    <div class="move-top page-scroll">
                        <a href="#page" aria-label="{{ __('web.back_to_top') }}">
                            <i class="bi bi-arrow-up" aria-hidden="true"></i>
                        </a>
                    </div>
                </div>
            </div>
            <!-- Container -->
        </section>
        <!-- Get a Quote Section End -->
    </div>
</div>
@endsection
