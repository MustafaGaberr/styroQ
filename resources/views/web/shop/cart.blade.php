@extends('web.layouts.app')

@section('css')

<title>{{env('APP_NAME')}} | {{__('web.cart')}}</title>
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
                cart: JSON.parse(JSON.stringify(initialCart)), // بيانات المنتجات داخل السلة
                lastSyncedCart: JSON.parse(JSON.stringify(initialCart)),
                busy: false,
                saveTimer: null,
                pendingRequest: null
            };
        },
        computed: {
            subtotal() {
                return this.cart.reduce((sum, item) => sum + item.price * item.qty, 0);
            },
            total() {
                return this.cart.reduce((sum, item) => sum + item.final_price * item.qty, 0);
            }
        },
        methods: {
            syncHeaderCount(count) {
                if (typeof window.updateHeaderCartCount === 'function' && typeof count !== 'undefined') {
                    window.updateHeaderCartCount(count);
                }
            },
            snapshotCart() {
                return JSON.parse(JSON.stringify(this.cart));
            },
            showCartError(messageEn, messageAr) {
                Swal.fire({
                    icon: 'error',
                    title: @json(app()->getLocale() === 'ar' ? 'خطأ' : 'Error'),
                    text: @json(app()->getLocale() === 'ar') ? messageAr : messageEn,
                });
            },
            changeQty(item, delta) {
                const currentQty = parseInt(item.qty, 10) || 1;
                const nextQty = Math.max(1, currentQty + delta);
                if (nextQty === currentQty) {
                    return;
                }
                item.qty = nextQty;
                this.schedulePersist();
            },
            onQuantityInput(item) {
                const normalizedQty = Math.max(1, parseInt(item.qty, 10) || 1);
                item.qty = normalizedQty;
                this.persistCart(false);
            },
            schedulePersist() {
                if (this.saveTimer) {
                    clearTimeout(this.saveTimer);
                }
                this.saveTimer = setTimeout(() => {
                    this.saveTimer = null;
                    this.persistCart(false);
                }, 200);
            },
            persistCart(showSuccess = false) {
                if (this.saveTimer) {
                    clearTimeout(this.saveTimer);
                    this.saveTimer = null;
                }

                const run = () => {
                    this.busy = true;
                    const productsPayload = this.cart.map(item => ({
                        product_id: item.product_id,
                        qty: Math.max(1, parseInt(item.qty, 10) || 1),
                    }));

                    return axios.post(cartUpdateUrl, {
                        _token: csrfToken,
                        products: productsPayload,
                    }, {
                        headers: {
                            'X-CSRF-TOKEN': csrfToken,
                            'Accept': 'application/json',
                        },
                    })
                    .then(response => {
                        if (Array.isArray(response.data?.products)) {
                            this.cart = response.data.products;
                        }
                        this.lastSyncedCart = this.snapshotCart();
                        this.syncHeaderCount(response.data?.cart_count);
                        if (this.cart.length === 0) {
                            window.location.reload();
                            return false;
                        }
                        if (showSuccess) {
                            Swal.fire({
                                icon: 'success',
                                title: "{{__('web.thank_you')}}",
                                text: "{{__('web.success_message')}}",
                            });
                        }
                        return true;
                    })
                    .catch(error => {
                        console.error("خطأ في تحديث الكمية:", error);
                        this.cart = JSON.parse(JSON.stringify(this.lastSyncedCart));
                        this.syncHeaderCount(this.cart.reduce((sum, item) => sum + (parseInt(item.qty, 10) || 0), 0));
                        this.showCartError(
                            'Unable to update cart. Please try again.',
                            'تعذر تحديث السلة. يرجى المحاولة مرة أخرى.'
                        );
                        return false;
                    })
                    .finally(() => {
                        this.busy = false;
                    });
                };

                const next = this.pendingRequest
                    ? this.pendingRequest.then(run, run)
                    : run();

                this.pendingRequest = next;
                next.finally(() => {
                    if (this.pendingRequest === next) {
                        this.pendingRequest = null;
                    }
                });
                return next;
            },
            removeItem(item, index) {
                if (!item || (!item.id && !item.product_id)) {
                    return;
                }
                if (this.saveTimer) {
                    clearTimeout(this.saveTimer);
                    this.saveTimer = null;
                }

                const targetProductId = item.product_id;
                const fallbackId = item.id;

                const run = () => {
                    const matched = this.cart.find(entry => entry.product_id === targetProductId);
                    const targetId = matched ? matched.id : fallbackId;
                    if (!targetId) {
                        return Promise.resolve();
                    }

                    this.busy = true;
                    const payload = new URLSearchParams();
                    payload.append('_method', 'DELETE');
                    payload.append('_token', csrfToken);

                    return axios.post(`${cartDestroyBaseUrl}/${targetId}`, payload, {
                        headers: {
                            'X-CSRF-TOKEN': csrfToken,
                            'Accept': 'application/json',
                        },
                    })
                    .then(response => {
                        if (Array.isArray(response.data?.products)) {
                            this.cart = response.data.products;
                        } else {
                            this.cart.splice(index, 1);
                        }
                        this.lastSyncedCart = this.snapshotCart();
                        this.syncHeaderCount(response.data?.cart_count);
                        if (this.cart.length === 0) {
                            window.location.reload();
                        }
                    })
                    .catch(error => {
                        console.error("Error removing cart item:", error);
                        this.showCartError(
                            'Unable to remove item from cart. Please try again.',
                            'تعذر حذف المنتج من السلة. يرجى المحاولة مرة أخرى.'
                        );
                    })
                    .finally(() => {
                        this.busy = false;
                    });
                };

                const next = this.pendingRequest
                    ? this.pendingRequest.then(run, run)
                    : run();

                this.pendingRequest = next;
                next.finally(() => {
                    if (this.pendingRequest === next) {
                        this.pendingRequest = null;
                    }
                });
                return next;
            },
            updateCart() {
                return this.persistCart(true);
            },
            proceedToCheckout() {
                if (this.saveTimer) {
                    clearTimeout(this.saveTimer);
                    this.saveTimer = null;
                    this.persistCart(false).then(ok => {
                        if (ok && this.cart.length > 0) {
                            window.location.href = checkoutUrl;
                        }
                    });
                    return;
                }
                if (this.pendingRequest) {
                    this.pendingRequest.then(ok => {
                        if (ok !== false && this.cart.length > 0) {
                            window.location.href = checkoutUrl;
                        }
                    });
                    return;
                }
                window.location.href = checkoutUrl;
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
                                                <th class="product-name">Product</th>
                                                <th class="product-price">Price</th>
                                                <th class="product-quantity">Quantity</th>
                                                <th class="product-subtotal">Total</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr class="shop-cart-form__cart-item cart_item text-body" v-for="(item, index) in cart" :key="item.id">
                                                <td class="product-remove"> <a href="javascript:void(0);" @click.prevent="removeItem(item, index)" class="remove">×</a></td>
                                                <td class="product-thumbnail">
                                                    <a href="javascript:void(0);">
                                                        <img width="400" height="400" :src="'{{asset(env('STORAGE_PATH').'/images/shop')}}/'+item.image" alt="">
                                                    </a>
                                                </td>
                                                <td class="product-name"> @{{item.name}}  @{{item.product_id}}</td>
                                                <td class="product-price"> 
                                                    <span class="shop-Price-amount amount text-small" v-if="item.discount>0">
                                                        <span class="shop-Price-currencySymbol">KWD</span>
                                                        <span class="text-decoration-line-through">@{{Number(item.price).toFixed(3)}}</span>
                                                        <br>
                                                        <span class="shop-Price-currencySymbol">KWD</span>
                                                        <span>@{{Number(item.final_price).toFixed(3)}}</span>
                                                    </span>
                                                    <span class="shop-Price-amount amount text-small" v-else>
                                                        <span class="shop-Price-currencySymbol">KWD</span>
                                                        <span>@{{Number(item.price).toFixed(3)}}</span>
                                                    </span>
                                                </td>
                                                <td class="product-quantity">
                                                    <!-- form inputs -->
                                                    <div id="quantity-form" class="quantity-form">
                                                        <!-- form group -->
                                                        <div class="form-group">
                                                            <input type="number" id="number" class="form-control me-1 cart-qty-input" v-model.number="item.qty" @change="onQuantityInput(item)" min="1" step="1" inputmode="numeric" />
                                                            <input @click.prevent="changeQty(item, -1)" class="minus" type="button" value="-">
                                                            <input @click.prevent="changeQty(item, 1)" class="plus" type="button" value="+">
                                                        </div>
                                                        <span class="clearfix"></span>
                                                    </div>
                                                    <!-- form inputs end -->
                                                </td>
                                                <td class="product-subtotal"> <span class="shop-Price-amount amount">
                                                    {{-- <span class="shop-Price-currencySymbol">KWD</span>
                                                    <span>@{{Number(item.qty*item.price).toFixed(3)}}</span> --}}

                                                    <span class="shop-Price-amount amount text-small" v-if="item.discount>0">
                                                        <span class="shop-Price-currencySymbol">KWD</span>
                                                        <span class="text-decoration-line-through">@{{Number(item.qty*item.price).toFixed(3)}}</span>
                                                        <br>
                                                        <span class="shop-Price-currencySymbol">KWD</span>
                                                        <span>@{{Number(item.qty*item.final_price).toFixed(3)}}</span>
                                                    </span>
                                                    <span class="shop-Price-amount amount text-small" v-else>
                                                        <span class="shop-Price-currencySymbol">KWD</span>
                                                        <span>@{{Number(item.qty*item.price).toFixed(3)}}</span>
                                                    </span>
                                                </td>
                                            </tr>
                                            <tr>
                                                <td colspan="6" class="actions">
                                                    <div class="coupon">
                                                        {{-- <input type="text" name="coupon_code" class="input-text me-3" placeholder="Coupon code">
                                                        <button type="submit" class="btn btn-default" name="apply_coupon">Apply coupon</button> --}}
                                                        <button type="button" @click.prevent="updateCart" class="btn btn-default" name="update_cart">Update cart</button>
                                                    </div>
                                                </td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                            <div class="cart-collaterals pad-top-60">
                                <div class="cart_totals ">
                                    <h3 class="mb-3">Cart totals</h3>
                                    <table class="shop_table shop_table_responsive" style="color: black">
                                        <tbody>
                                            <tr class="cart-subtotal">
                                                <th>Subtotal</th>
                                                <td><span class="shop-Price-amount amount"><span class="shop-Price-currencySymbol">KWD</span>@{{Number(subtotal).toFixed(3)}}</span>
                                                </td>
                                            </tr>
                                            <tr class="order-total">
                                                <th>Total</th>
                                                <td><strong><span class="shop-Price-amount amount"><span class="shop-Price-currencySymbol">KWD</span>@{{Number(total).toFixed(3)}}</span></strong></td>
                                            </tr>
                                        </tbody>
                                    </table>
                                    <div class="wc-proceed-to-checkout"> <a href="{{route('web.checkout')}}" @click.prevent="proceedToCheckout" class="btn btn-default checkout-btn mt-4"> Checkout</a></div>
                                </div>
                            </div>
                        </div>
                        @else
                        <div class="shop text-center">
                            <h2 class="mx-5 text-black-50">Your cart is empty</h2>
                            <a href="{{route('web.shop')}}" class="btn btn-default mt-5">
                                <i class="fa fa-shopping-cart"></i> Start Shopping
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
                            <h3 class="get-quote text-center text-uppercase">Get A Free Quote / Need a Help ?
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