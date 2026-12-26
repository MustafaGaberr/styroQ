@extends('web.layouts.app')

@section('css')

@section('title', config('app.name').' | '.__('web.order_confirmation'))
<link href="https://cdn.jsdelivr.net/npm/sweetalert2@11.14.5/dist/sweetalert2.min.css" rel="stylesheet">
<style>
    .shop-Price-currencySymbol{
        font-size: small;
        color: #00acee;
        margin-right: 2px;
    }
</style>
 <style>
  
    .invoice-container {
      max-width: 100%;
      margin: 40px auto;
      background: #fff;
      padding: 30px;
      box-shadow: 0 4px 12px rgba(0,0,0,0.05);
      color:#000 !important;
    }
    .header {
      display: flex;
      justify-content: space-between;
      align-items: center;
    }
    .header .logo {
      font-size: 1.6rem;
      font-weight: bold;
      color: #2E86C1;
      background:#000;
    }
    .header .invoice-info {
      text-align: right;
      font-size: 0.9rem;
    }
    .invoice-info b { display: inline-block; width: 100px; }
    hr {
      margin: 20px 0;
      border: none;
      border-top: 1px solid #eee;
    }
    .bill-to {
      margin-bottom: 25px;
      font-size: 0.9rem;
    }
    .items table {
      width: 100%;
      border-collapse: collapse;
      margin-bottom: 20px;
    }
    .items th,
    .items td {
      padding: 8px 12px;
      border-bottom: 1px solid #eee;
      text-align: left;
    }
    .items th {
      background: #f7f7f7;
      font-weight: 600;
    }
    .summary {
      float: right;
      width: 300px;
      font-size: 0.95rem;
    }
    .summary table {
      width: 100%;
    }
    .summary td {
      padding: 6px 8px;
    }
    .summary .total {
      font-weight: bold;
      font-size: 1.2rem;
    }
    .notes {
      margin-top: 40px;
      font-size: 0.85rem;
      color: #555;
    }
    @media (max-width: 600px) {
      .header {
        flex-direction: column;
        text-align: center;
      }
      .summary {
        width: 100%;
        float: none;
        margin-top: 20px;
      }
    }
  </style>
@endsection

@section('js')
{{-- <script src="https://unpkg.com/vue@3/dist/vue.global.js"></script> --}}
<script src="https://cdn.jsdelivr.net/npm/vue@3.5.13/dist/vue.global.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/axios/1.7.8/axios.min.js" integrity="sha512-v8+bPcpk4Sj7CKB11+gK/FnsbgQ15jTwZamnBf/xDmiQDcgOIYufBo6Acu1y30vrk8gg5su4x0CG3zfPaq5Fcg==" crossorigin="anonymous" referrerpolicy="no-referrer"></script>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.14.5/dist/sweetalert2.all.min.js"></script>


@endsection
@section('content')
<!-- page-header 
<div class="page-title-wrap typo-white">
    <div class="page-title-wrap-inner section-bg-img" data-bg="{{asset('web_assets/images/bg/page-title-bg.jpg')}}">
        <span class="black-overlay"></span>
        <div class="container">
            <div class="row text-center">
                <div class="col-md-12">
                    <div class="page-title-inner">
                        <div id="breadcrumb" class="breadcrumb mb-1 mb-lg-2">
                            <a href="{{route('web.home')}}" class="theme-color">{{__('web.home')}}</a>
                            <span class="current">{{__('web.thanks')}}</span>
                        </div>
                        <h1 class="page-title mb-0">{{__('web.thanks')}}</h1>                                    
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
          <div class="invoice-container">
    <div class="header">
      <div class="logo">
          <img src="https://styroq.com/storages/images/site/v6OTC2l8tk9ueiEStjmenBIJe05uxqqV53o4rBHB.png" style="width:180px"/>
      </div>
      <div class="invoice-info">
        <div><b>Invoice #:</b> INV-{{$order->id}}</div>
        <div><b>Date:</b> {{$order->created_at->format('Y-m-d')}}</div>
        @php
          $paymentState = $order->payment_state;
          $paymentLabel = match ($paymentState) {
              'paid' => 'Paid',
              'failed' => 'Failed',
              'expired' => 'Expired',
              'cancelled' => 'Cancelled',
              'legacy_unknown' => ((int) $order->status === 2 ? 'Delivered' : 'Cancelled'),
              default => 'Not Paid',
          };
          $fulfillment = $order->fulfillment_status ?? 'open';
        @endphp
        <div><b>Status:</b> {{ $paymentLabel }}</div>
        @if($fulfillment === 'delivered')
            <div><b>Fulfillment:</b> Delivered</div>
        @elseif($fulfillment === 'cancelled')
            <div><b>Fulfillment:</b> Cancelled</div>
        @endif
        @if($order->isPayableState() && ! $order->isGatewayInvoiceTerminal() && $order->mf_invoice_url)
            <a href="{{ route('web.shop.resume-payment', $order) }}" rel="noreferrer">
                {{ app()->getLocale() === 'ar' ? 'متابعة الدفع' : 'Resume payment' }}
            </a>
        @endif
        <div><b>Shipping:</b> {{$order->shipping_method->name_en}}</div>
      </div>
    </div>
    <hr/>
    <div class="bill-to">
      <strong>Bill To:</strong><br/>
      {{$order->fname .' '. $order->lname}}<br/>
      {{$order->address_1}}<br/>
      {{$order->city}}, {{$order->postcode}}  <br/>
      {{$order->email}}
    </div>
    <div class="items">
      <table>
        <thead>
          <tr>
            <th>#</th>
            <th>Description</th>
            <th>Qty</th>
            <th>Unit Price</th>
            <th>Line Total</th>
          </tr>
        </thead>
        <tbody>
          @foreach($order->details as $key => $item)
          <tr><td>{{$key + 1}}</td><td>{{$item->product? $item->product->name:'...'}}</td><td>{{$item->qty}}</td><td>KWD {{$item->price}}</td><td>KWD {{ $item->price }}</td></tr>
          @endforeach
        </tbody>
      </table>
    </div>
    <div class="summary">
      <table>
        <tr><td>Shipping Cost:</td><td>KWD {{ number_format($order->shipping_method->cost, 2) }}</td></tr>
        <tr class="total"><td>Grand Total:</td><td>KWD {{number_format($order->total, 2)}}</td></tr>
      </table>
    </div>
    <div style="clear: both;"></div>
    <div class="notes">
      
    </div>
  </div>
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