@extends('web.layouts.app')

@section('css')

@section('title', config('app.name').' | '.__('web.cart'))
<link href="https://cdn.jsdelivr.net/npm/sweetalert2@11.14.5/dist/sweetalert2.min.css" rel="stylesheet">
<style>
    .shop-Price-currencySymbol{
        font-size: small;
        color: #00acee;
        margin-right: 2px;
    }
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
{{-- <script src="https://unpkg.com/vue@3/dist/vue.global.js"></script> --}}
<script src="https://cdn.jsdelivr.net/npm/vue@3.5.13/dist/vue.global.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/axios/1.7.8/axios.min.js" integrity="sha512-v8+bPcpk4Sj7CKB11+gK/FnsbgQ15jTwZamnBf/xDmiQDcgOIYufBo6Acu1y30vrk8gg5su4x0CG3zfPaq5Fcg==" crossorigin="anonymous" referrerpolicy="no-referrer"></script>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.14.5/dist/sweetalert2.all.min.js"></script>
@if(session()->has('success_message'))
<script type="text/javascript">
    jQuery(document).ready(function () {
        Swal.fire({
            icon: 'success',
            title: "{{__('web.thank_you')}}",
            text: "{{session()->get('success_message')}}",
        })
    });
</script>
@endif
@if(session('success_message'))
<script type="text/javascript">
    jQuery(document).ready(function () {
        Swal.fire({
            icon: 'success',
            title: "{{__('web.thank_you')}}",
            text: "{{session('success_message')}}",
        })
    });
</script>
@endif

<script>
    const { createApp } = Vue;
    const csrfToken = "{{ csrf_token() }}";
    const cartDestroyBaseUrl = "{{ route('web.cart.index') }}";
    const cartUpdateUrl = "{{ route('web.cart_update') }}";
    const checkoutUrl = "{{ route('web.checkout') }}";
    const initialCart = @json($products);
    
    createApp({
        data() {
            return {
                cart: JSON.parse(JSON.stringify(initialCart)), // Desired displayed state
                confirmedCart: JSON.parse(JSON.stringify(initialCart)), // Last confirmed server state
                desiredRevision: 0,
                syncedRevision: 0,
                pendingRemovals: [],
                busy: false,
                flushing: false,
                checkoutPending: false,
                lastSyncFailed: false,
                saveTimer: null,
                syncLoopPromise: null
            };
        },
        computed: {
            subtotal() {
                return this.cart.reduce((sum, item) => sum + Number(item.price) * this.safeDisplayQty(item.qty), 0);
            },
            total() {
                return this.cart.reduce((sum, item) => sum + Number(item.final_price) * this.safeDisplayQty(item.qty), 0);
            }
        },
        methods: {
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
            showCartError(messageEn, messageAr) {
                Swal.fire({
                    icon: 'error',
                    title: @json(app()->getLocale() === 'ar' ? 'خطأ' : 'Error'),
                    text: @json(app()->getLocale() === 'ar') ? messageAr : messageEn,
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
                this.syncHeaderCount(this.desiredCartCount());
                this.schedulePersist(250);
            },
            onQuantityInput(item) {
                item.qty = this.normalizeQty(item.qty);
                this.desiredRevision += 1;
                this.lastSyncFailed = false;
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
                        window.location.reload();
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
                    this.syncedRevision = requestRevision;
                    this.syncHeaderCount(0);
                    window.location.reload();
                    return;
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
                                    const response = await axios.post(`${cartDestroyBaseUrl}/${confirmedEntry.id}`, payload, {
                                        headers: {
                                            'X-CSRF-TOKEN': csrfToken,
                                            'Accept': 'application/json',
                                        },
                                    });
                                    this.pendingRemovals.shift();
                                    consecutiveErrors = 0;
                                    this.lastSyncFailed = false;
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
                                    this.showCartError(
                                        'Unable to remove item from cart. Please try again.',
                                        'تعذر حذف المنتج من السلة. يرجى المحاولة مرة أخرى.'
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
                                this.syncHeaderCount(this.desiredCartCount());
                                continue;
                            }

                            try {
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
                                this.showCartError(
                                    'Unable to update cart. Please try again.',
                                    'تعذر تحديث السلة. يرجى المحاولة مرة أخرى.'
                                );
                                break;
                            }
                        }
                    } finally {
                        this.busy = false;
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
<!-- page-header -->
<div class="page-title-wrap typo-white">
    <div class="page-title-wrap-inner section-bg-img" data-bg="{{asset('web_assets/images/bg/page-title-bg.jpg')}}">
        <span class="black-overlay"></span>
        <div class="container">
            <div class="row text-center">
                <div class="col-md-12">
                    <div class="page-title-inner">
                        <div id="breadcrumb" class="breadcrumb mb-1 mb-lg-2">
                            <a href="{{route('web.home')}}" class="theme-color">{{__('web.home')}}</a>
                            <span class="current">{{__('web.cart')}}</span>
                        </div>
                        <h1 class="page-title mb-0">{{__('web.cart')}}</h1>                                    
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<!-- page-header -->

<div class="content-wrapper pad-none" id="cart-app">
    <div class="content-inner">					
        <!-- Shop Section -->
        <section id="shop-section" class="shop-section">
            <!-- Container -->
            <div class="container">
                <!-- row -->
                <div class="row">
                    <!-- col -->
                    <div class="col-md-12">
                        @if (count($products) > 0)
                        <!-- shop -->
                        <div class="shop">
                            <div class="shop-notices-wrapper"></div>
                            <div class="shop-cart-form">
                                <div id="quantity-form" action="{{route('web.cart.update',['cart'=>1])}}" method="post" class="quantity-form">
                                    @csrf
                                    {{method_field('PUT')}}
                                    <table class="shop_table shop_table_responsive cart shop-cart-form__contents w-100">
                                        <thead>
                                            <tr>
                                                <th class="product-remove"></th>
                                                <th class="product-thumbnail"></th>
                                                <th class="product-name">{{__('web.product')}}</th>
                                                <th class="product-price">{{__('web.price')}}</th>
                                                <th class="product-quantity">{{__('web.quantity')}}</th>
                                                <th class="product-subtotal">{{__('web.total')}}</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr class="shop-cart-form__cart-item cart_item text-body" v-for="(item, index) in cart" :key="item.product_id">
                                                <td class="product-remove"> <a href="javascript:void(0);" @click.prevent="removeItem(item, index)" class="remove">×</a></td>
                                                <td class="product-thumbnail">
                                                    <a href="javascript:void(0);">
                                                        <img width="400" height="400" :src="'{{asset(env('STORAGE_PATH').'/images/shop')}}/'+item.image" alt="">
                                                    </a>
                                                </td>
                                                <td class="product-name"> @{{item.name}}  @{{item.product_id}}</td>
                                                <td class="product-price"> 
                                                    <span class="shop-Price-amount amount text-small" v-if="item.discount>0">
                                                        <span class="shop-Price-currencySymbol">{{__('web.currency')}}</span>
                                                        <span class="text-decoration-line-through">@{{Number(item.price).toFixed(3)}}</span>
                                                        <br>
                                                        <span class="shop-Price-currencySymbol">{{__('web.currency')}}</span>
                                                        <span>@{{Number(item.final_price).toFixed(3)}}</span>
                                                    </span>
                                                    <span class="shop-Price-amount amount text-small" v-else>
                                                        <span class="shop-Price-currencySymbol">{{__('web.currency')}}</span>
                                                        <span>@{{Number(item.price).toFixed(3)}}</span>
                                                    </span>
                                                </td>
                                                <td class="product-quantity">
                                                    <!-- form inputs -->
                                                    <div id="quantity-form" class="quantity-form">
                                                        <!-- form group -->
                                                        <div class="form-group">
                                                            <input type="number" id="number" class="form-control me-1 cart-qty-input" v-model.number="item.qty" @input="onQuantityTyping(item)" @change="onQuantityInput(item)" min="1" step="1" inputmode="numeric" />
                                                            <input @click.prevent="changeQty(item, -1)" class="minus" type="button" value="-">
                                                            <input @click.prevent="changeQty(item, 1)" class="plus" type="button" value="+">
                                                        </div>
                                                        <span class="clearfix"></span>
                                                    </div>
                                                    <!-- form inputs end -->
                                                </td>
                                                <td class="product-subtotal"> <span class="shop-Price-amount amount">
                                                    {{-- <span class="shop-Price-currencySymbol">{{__('web.currency')}}</span>
                                                    <span>@{{Number(item.qty*item.price).toFixed(3)}}</span> --}}

                                                    <span class="shop-Price-amount amount text-small" v-if="item.discount>0">
                                                        <span class="shop-Price-currencySymbol">{{__('web.currency')}}</span>
                                                        <span class="text-decoration-line-through">@{{Number(item.qty*item.price).toFixed(3)}}</span>
                                                        <br>
                                                        <span class="shop-Price-currencySymbol">{{__('web.currency')}}</span>
                                                        <span>@{{Number(item.qty*item.final_price).toFixed(3)}}</span>
                                                    </span>
                                                    <span class="shop-Price-amount amount text-small" v-else>
                                                        <span class="shop-Price-currencySymbol">{{__('web.currency')}}</span>
                                                        <span>@{{Number(item.qty*item.price).toFixed(3)}}</span>
                                                    </span>
                                                </td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                            <div class="cart-collaterals pad-top-60">
                                <div class="cart_totals ">
                                    <h3 class="mb-3">{{__('web.cart_totals')}}</h3>
                                    <table class="shop_table shop_table_responsive" style="color: black">
                                        <tbody>
                                            <tr class="cart-subtotal">
                                                <th>{{__('web.subtotal')}}</th>
                                                <td><span class="shop-Price-amount amount"><span class="shop-Price-currencySymbol">{{__('web.currency')}}</span>@{{Number(subtotal).toFixed(3)}}</span>
                                                </td>
                                            </tr>
                                            <tr class="order-total">
                                                <th>{{__('web.total')}}</th>
                                                <td><strong><span class="shop-Price-amount amount"><span class="shop-Price-currencySymbol">{{__('web.currency')}}</span>@{{Number(total).toFixed(3)}}</span></strong></td>
                                            </tr>
                                        </tbody>
                                    </table>
                                    <div class="wc-proceed-to-checkout"> <a href="{{route('web.checkout')}}" @click.prevent="proceedToCheckout" class="btn btn-default checkout-btn mt-4"> {{__('web.checkout')}}</a></div>
                                </div>
                            </div>
                        </div>
                        @else
                        <div class="shop text-center">
                            <h2 class="mx-5 text-black-50">{{__('web.cart_empty')}}</h2>
                            <a href="{{route('web.shop')}}" class="btn btn-default mt-5">
                                <span class="menu-svg-icon">@include('web.partials.icon', ['name' => 'cart'])</span> {{__('web.start_shopping')}}
                            </a>
                        </div>
                        
                        @endif
                    </div>
                    <!-- col -->
                </div>
                <!-- row -->
            </div>
            <!-- container -->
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
                        <a href="#page">
                            <i class="bi bi-arrow-up"></i>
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