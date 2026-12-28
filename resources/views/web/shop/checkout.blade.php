@extends('web.layouts.app')

@section('css')

@section('title', config('app.name').' | '.__('web.checkout'))
<link href="https://cdn.jsdelivr.net/npm/sweetalert2@11.14.5/dist/sweetalert2.min.css" rel="stylesheet">
<style>
    .shop-Price-currencySymbol{
        font-size: x-small;
        color: #00acee;
        margin-right: 2px;
    }
    input, select{
        color: black !important;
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
    document.addEventListener('DOMContentLoaded', function () {
        if (window.styroqToast) {
            window.styroqToast.success("{{__('web.success_message')}}", {
                title: "{{__('web.thank_you')}}",
                duration: 4000
            });
        } else if (typeof Swal !== 'undefined') {
            Swal.fire({
                icon: 'success',
                title: "{{__('web.thank_you')}}",
                text: "{{__('web.success_message')}}",
            });
        }
    });
</script>
@endif

<script>
    const { createApp } = Vue;
    
    createApp({
        data() {
            return {
                cart: @json($products), // بيانات المنتجات داخل السلة
                shipping_methods: @json($shipping_methods), // بيانات المنتجات داخل السلة
                countries: @json($countries), // بيانات المنتجات داخل السلة
                user: @json(auth()->user()), // بيانات المنتجات داخل السلة
                data:{
                    fname: "{{old('fname')}}",
                    lname: "{{old('lname')}}",
                    phone: "{{old('phone')}}",
                    email: "{{old('email')}}",
                    address_1: "{{old('address_1')}}",
                    address_2: "{{old('address_2')}}",
                    country_id: "{{old('country_id')}}",
                    shipping_method_id:"{{old('shipping_method_id')}}",
                    city: "{{old('city')}}",
                    postcode: "{{old('postcode')}}",
                    notes: "{{old('notes')}}",
                    company: "{{old('company')}}",
                },
            };
        },
        created() {
            let parts = this.user.name.trim().split(/\s+/);
            
            this.data.shipping_method_id = this.shipping_methods[0].id
            this.data.country_id = this.countries[0].id
            this.data.email = this.user.email
            this.data.fname = parts[0] || "";
            this.data.lname = parts.slice(1).join(" ") || "";
        },
        computed: {
            subtotal() {
                let total = this.cart.reduce((sum, item) => sum + item.final_price * item.qty, 0);
                return total
            },
            total() {
                let total = this.cart.reduce((sum, item) => sum + item.final_price * item.qty, 0);
                if (this.data.shipping_method_id) {
                    total += Number(this.shipping_methods.filter(o => o.id == this.data.shipping_method_id)[0].cost);
                }
                return total
            }
        },
        methods: {
            updateCart() {
                axios.post("{{route('web.cart_update')}}", {
                    products: this.cart,
                })
                .then(response => {
                    if (window.styroqToast) {
                        window.styroqToast.success("{{__('web.success_message')}}", {
                            title: "{{__('web.thank_you')}}",
                            duration: 3200
                        });
                    } else if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            icon: 'success',
                            title: "{{__('web.thank_you')}}",
                            text: "{{__('web.success_message')}}",
                        });
                    }
                })
                .catch(error => {
                    console.error("خطأ في تحديث الكمية:", error);
                });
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
                            <span class="current">{{__('web.checkout')}}</span>
                        </div>
                        <h1 class="page-title mb-0">{{__('web.checkout')}}</h1>                                    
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
                <!-- shop -->
                <div class="shop">
                    <!-- Row -->
                    @if (false)
                    
                    <div class="row">
                        <!-- Col -->
                        <div class="col-md-12">
                            <!-- Accordion Wrapper -->
                            <div id="accordion" class="accordion-main">
                                <div class="accordion-inner accordion-style-2 mb-5">
                                    <!-- Card -->
                                    <div class="card accordion-panel p-0">
                                        <div class="card-header card-inner" id="accordionOne">
                                            <p class="mb-0">
                                                <span class="title-text"><span class="ti-folder theme-color me-3"></span>Have a coupon?</span>
                                                <a class="acc-btn btn-link" data-toggle="collapse" data-target="#collapseOne">
                                                    <span class="title-text text-info me-2">Click here to enter your code</span>
                                                </a>
                                            </p>
                                        </div>
                                        
                                        <div id="collapseOne" class="collapse" aria-labelledby="accordionOne" data-parent="#accordion">
                                            <div class="card-body">
                                                <form class="checkout-coupon" method="post">
                                                    <p>If you have a coupon code, please apply it below.</p>
                                                    <div class="form-group">
                                                        <input type="text" name="coupon_code" class="form-control w-50 d-inline-block me-4" placeholder="Coupon code" id="coupon_code" value="">
                                                        <button type="submit" class="button" name="apply_coupon" value="Apply coupon">Apply coupon</button>
                                                    </div>
                                                    <div class="clear"></div>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                    <!-- Card -->
                                </div>
                                <!-- Accordion inner -->
                            </div>
                            <!-- Accordion Wrapper -->
                        </div>
                        <!-- Col -->
                    </div>
                    @endif
                    <!-- Row -->
                    <!-- Form -->
                    <div class="checkout-form-wrap">
                        <h3 class="mb-4">{{__('web.billing_details')}}</h3>
                        <!-- form inputs -->
                        <form id="checkout-form" action="{{route('web.invoice.url')}}" method="POST" class="checkout-form">
                            @csrf
                            <!-- row -->
                            <div class="row">
                                <!-- col -->
                                <div class="col-md-6">
                                    <div class="checkout shop-checkout">
                                        <!-- Contact Form -->
                                        <div class="contact-form-4">
                                            <div class="row">
                                                <div class="col-md-6">
                                                    <!-- form group -->
                                                    <div class="form-group">
                                                        <input v-model="data.fname" id="fname" class="form-control" name="fname" placeholder="{{__('web.first_name')}}" data-bv-field="name" type="text" required />
                                                    </div>
                                                </div>
                                                <div class="col-md-6">
                                                    <!-- form group -->
                                                    <div class="form-group">
                                                        <input v-model="data.lname" id="lname" class="form-control" name="lname" placeholder="{{__('web.last_name')}}" data-bv-field="name" type="text" required />
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="row">
                                                <div class="col-md-12">
                                                    <!-- form group -->
                                                    <div class="form-group">
                                                        <input v-model="data.company" id="company" class="form-control" name="company" placeholder="{{__('web.company_optional')}}" data-bv-field="company" type="text">
                                                    </div>
                                                    <!-- form group -->
                                                    <div class="form-group">
                                                        <select v-model="data.country_id" id="country" class="form-control" name="country_id" data-bv-field="country" placeholder="{{__('web.select_country')}}" required>
                                                            @foreach ($countries as $country)
                                                            <option value="{{$country->id}}">{{$country->name}}</option>
                                                            @endforeach
                                                        </select>
                                                    </div>
                                                    <div class="form-group">
                                                        <input v-model="data.city" id="city" class="form-control" name="city" data-bv-field="city" placeholder="{{__('web.town_city')}}" type="text" required>
                                                    </div>
                                                    <!-- form group -->
                                                    <div class="form-group">
                                                        <label>{{__('web.street_address')}}</label>
                                                        <input v-model="data.address_1" id="address1" class="form-control" name="address_1" placeholder="{{__('web.house_street')}}" data-bv-field="address1" type="text" required>
                                                        <input v-model="data.address_2" id="address2" class="form-control" name="address_2" placeholder="{{__('web.apartment_optional')}}" data-bv-field="address2" type="text">
                                                    </div>
                                                    <!-- form group -->
                                                    <div class="form-group">
                                                        <input v-model="data.postcode" id="pincode" class="form-control" name="postcode" data-bv-field="pincode" placeholder="{{__('web.postcode')}}" type="number" required>
                                                    </div>
                                                    <!-- form group -->
                                                    <div class="form-group">
                                                        <input v-model="data.phone" id="phone" class="form-control" name="phone" data-bv-field="phone" placeholder="{{__('web.phone')}}" type="text" required>
                                                    </div>
                                                    <!-- form group -->
                                                    <div class="form-group">
                                                        <input v-model="data.email" id="email" class="form-control" name="email" placeholder="{{__('web.email')}}" data-bv-field="email" type="email" required>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <!-- contact-form-7 -->
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="contact-message checkout-form-wrap">
                                        <h3>{{__('web.additional_info')}}</h3>
                                        <!-- form group -->
                                        <div class="form-group">
                                            <label>{{__('web.order_notes')}}</label>
                                            <textarea v-model="data.notes" id="message" class="textarea d-block w-100" rows="4" name="notes" placeholder="{{__('web.order_notes_placeholder')}}" data-bv-field="message"></textarea>
                                        </div>
                                    </div>
                                    {{-- radio button --}}
                                    <h3 class="mt-4 mb-2">{{__('web.shipping')}}</h3>
                                    <div class="form-group text-dark" >
                                        <div class="custom-control custom-radio" v-for="shipping_method in shipping_methods">
                                            <input v-model="data.shipping_method_id" :value="shipping_method.id" type="radio" :id="'customRadio'+shipping_method.id" name="shipping_method_id" class="custom-control-input">
                                            <label class="custom-control-label ms-2" :for="'customRadio'+shipping_method.id">
                                                @{{shipping_method.name}} 
                                                <span>
                                                    <span class="shop-Price-currencySymbol">{{__('web.currency')}}</span>
                                                    (@{{shipping_method.cost}})
                                                </span>
                                            </label>
                                        </div>
                                        {{-- <div class="custom-control custom-radio">
                                            <input type="radio" id="customRadio2" name="customRadio" class="custom-control-input">
                                            <label class="custom-control-label" for="customRadio2">Paypal</label>
                                        </div> --}}
                                    </div>
                                </div>
                            </div>
                            <span class="clearfix"></span>
                            <!-- form inputs end -->
                            <p id="contact-status-msg" class="hide"></p>
                            <!-- Form End-->
                            <div class="order-wrap">
                                <h3 class="mt-5">{{__('web.your_order')}}</h3>
                                <div id="order_review" class="shop-checkout-review-order">
                                    <table class="shop_table shop-checkout-review-order-table text-dark">
                                        <thead>
                                            <tr>
                                                <th class="product-name">{{__('web.product')}}</th>
                                                <th class="product-total">{{__('web.total')}}</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr class="cart_item checkout-item" v-for="(item, index) in cart" :key="item.id">
                                                <td class="product-name">
                                                    @{{item.name}} <strong class="product-quantity">× @{{item.qty}}</strong> 
                                                </td>
                                                
                                                <td class="product-total"> 
                                                    <span class="shop-Price-amount amount">
                                                        <span class="shop-Price-currencySymbol">{{__('web.currency')}}</span>@{{Number(item.final_price).toFixed(3)}}
                                                    </span>
                                                </td>
                                            </tr>
                                        </tbody>
                                        <tfoot>
                                            <tr class="cart-subtotal checkout-item">
                                                <th>{{__('web.subtotal')}}</th>
                                                <td>
                                                    <span class="shop-Price-amount amount">
                                                        <span class="shop-Price-currencySymbol">{{__('web.currency')}}</span>
                                                        @{{Number(subtotal).toFixed(3)}}
                                                    </span>
                                                </td>
                                            </tr>
                                            
                                            <tr class="order-total checkout-item">
                                                <th>{{__('web.total')}}</th>
                                                <td>
                                                    <strong>
                                                        <span class="shop-Price-amount amount">
                                                            <span class="shop-Price-currencySymbol">{{__('web.currency')}}</span>
                                                            @{{Number(total).toFixed(3)}}    
                                                        </span>
                                                    </strong>
                                                </td>
                                            </tr>
                                        </tfoot>
                                    </table>
                                    <div class="shop-checkout-payment">
                                        <input type="submit" class="btn btn-default mt-4 alt" value="{{__('web.place_order')}}" />
                                        {{-- <a href="{{route('web.invoice.url')}}" class="btn btn-default mt-4 alt">Place order</a> --}}
                                    </div>
                                </div>
                            </div>
                            <!-- order wrap -->
                        </form>
                        <!-- Checkout Form -->
                    </div>
                    <!-- Checkout wrap -->
                </div>
                <!-- shop -->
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