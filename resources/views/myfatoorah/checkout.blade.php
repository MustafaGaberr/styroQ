<!DOCTYPE html>
<html lang="{{app()->getLocale()}}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>{{__('myfatoorah.pageCheckout')}}</title>
        <link rel="stylesheet" href="{{asset('vendors/myfatoorah/css/style.css')}}"/>
        <style>
            *, *::before, *::after {
                box-sizing: border-box;
            }
            html, body {
                margin: 0;
                padding: 0;
                background-color: #f8fafc;
                color: #0f172a;
                font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            }
            body {
                min-height: 100vh;
                padding: 32px 16px;
                display: flex;
                flex-direction: column;
                align-items: center;
                justify-content: flex-start;
            }
            .mf-payment-methods-container {
                width: 100%;
                max-width: 640px;
                margin: 0 auto;
                padding: 28px 24px;
                background-color: #ffffff;
                border: 1px solid #e2e8f0;
                border-radius: 16px;
                box-shadow: 0 4px 20px rgba(15, 23, 42, 0.06);
            }
            .mf-grey-text {
                color: #0f172a;
                font-size: 18px;
                font-weight: 700;
                margin-bottom: 18px;
            }
            .mf-card-container {
                border: 1.5px solid #e2e8f0;
                border-radius: 12px;
                padding: 14px 16px;
                margin-bottom: 10px;
                background-color: #ffffff;
                cursor: pointer;
                transition: border-color 0.16s ease, background-color 0.16s ease, box-shadow 0.16s ease;
            }
            .mf-card-container:hover,
            .mf-card-container:focus-visible {
                border-color: #00acee;
                background-color: #f0f9ff;
                box-shadow: 0 0 0 3px rgba(0, 172, 238, 0.16);
                outline: none;
            }
            .mf-pay-now-btn {
                width: 100%;
                min-height: 48px;
                margin-top: 12px;
                border: none;
                border-radius: 10px;
                padding: 12px 20px;
                background-color: #00acee !important;
                color: #ffffff !important;
                font-size: 15.5px;
                font-weight: 700;
                cursor: pointer;
                box-shadow: 0 4px 14px rgba(0, 172, 238, 0.28);
                transition: background-color 0.18s ease, box-shadow 0.18s ease;
            }
            .mf-pay-now-btn:hover {
                background-color: #0095cf !important;
                box-shadow: 0 6px 18px rgba(0, 149, 207, 0.34);
            }
            .mf-pay-now-btn:focus-visible {
                outline: 2px solid #00acee;
                outline-offset: 2px;
                box-shadow: 0 0 0 4px rgba(0, 172, 238, 0.24);
            }
            @media (max-width: 575.98px) {
                body {
                    padding: 16px 12px;
                }
                .mf-payment-methods-container {
                    padding: 20px 16px;
                    border-radius: 12px;
                }
            }
        </style>
    </head>

    <body dir="{{App::isLocale('ar') ? 'rtl' : 'ltr'}}">
        <div class="mf-payment-methods-container" id="mf-noPaymentGateways">
            <div class="mf-danger-text">
                {{__('myfatoorah.noPaymentGateways')}}
            </div>
        </div>
        <div class="mf-payment-methods-container" id="mf-paymentGateways" >
            <div class="mf-grey-text">
                {{__('myfatoorah.howWouldYouLikeToPay')}}
            </div>

            <!-- Google Pay & Apple Pay -->
            <div id="mf-sectionButtons">
                <!-- Apple Pay -->
                @if(!empty($paymentMethods['ap']))
                <div id="mf-sectionAP">
                    <div id="mf-ap-element" style="height: 40px;"></div>
                </div>
                @endif
                <!-- Google Pay -->
                @if(!empty($paymentMethods['gp']))
                <div id="mf-sectionGP">
                    <div id="mf-gp-element"></div>
                </div>
                @endif
            </div>

            @if(!empty($paymentMethods['cards'] ))
            <div id="mf-sectionCard">
                <div class="mf-divider card-divider" id="mf-payWith-cardDivider">
                    <span class="mf-divider-span" id="mf-payWith-divider">
                        <span id="mf-or-cardsDivider">
                            {{!empty($paymentMethods['ap'] ) || !empty($paymentMethods['gp'] ) ? __('myfatoorah.or') : ''}}
                        </span>
                        {{__('myfatoorah.payWith')}}
                    </span>
                </div>
                <div id="mf-cards">
                    @include('myfatoorah.includes.sectionCards')
                </div>
            </div>
            @endif

            <!-- Payment Form -->
            @if(!empty($paymentMethods['form']))
            <div class="mf-divider">
                <span class="mf-divider-span">
                    <span id="mf-or-formDivider">
                        {{!empty($paymentMethods['cards'] ) || !empty($paymentMethods['ap'] ) || !empty($paymentMethods['gp'] ) ? __('myfatoorah.or') :''}}
                    </span>
                    {{__('myfatoorah.insertCardDetails')}}
                </span>
            </div>
            <div id="mf-form-element" style="width:99%; max-width:800px; padding: 0rem 0.2rem"></div>

            <button class="mf-btn mf-pay-now-btn" onclick="submit()" type="button" style="
                    border: none; border-radius: 8px;
                    padding: 7px 3px; background-color: #0293cc">
                <span class="mf-pay-now-span">
                    {{__('myfatoorah.payNow')}}
                </span>
            </button>
            @endif

            <script src="{{asset('vendors/myfatoorah/js/checkout.js')}}"></script>
            <script>
                function mfCallback(response) {
                    window.location.href = "{{url('myfatoorah')}}?sid=" + response.sessionId;
                }
            </script>

            <!-- Google Pay Scripts -->
            @if(!empty($paymentMethods['gp']))
            @include('myfatoorah.includes.sectionGooglePay')
            @endif

            <!-- Apple Pay Scripts -->
            @if(!empty($paymentMethods['ap']))
            @include('myfatoorah.includes.sectionApplePay')
            @endif

            <!-- Payment Form Scripts -->
            @if(!empty($paymentMethods['form']))
            @include('myfatoorah.includes.sectionForm')
            @endif
        </div>
    </body>
</html>
