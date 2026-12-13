<?php

namespace App\Http\Controllers;

use App\Models\Shop\Order;
use App\Repository\Facades\ShopOrderFacade;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Contracts\View\View;
use MyFatoorah\Library\MyFatoorah;
use MyFatoorah\Library\API\Payment\MyFatoorahPayment;
use MyFatoorah\Library\API\Payment\MyFatoorahPaymentEmbedded;
use MyFatoorah\Library\API\Payment\MyFatoorahPaymentStatus;
use App\Mail\OrderSuccessMail;
use Illuminate\Support\Facades\Mail;
use Exception;

class MyFatoorahController extends Controller {

    /**
     * @var array
     */
    public $mfConfig = [];

//-----------------------------------------------------------------------------------------------------------------------------------------

    /**
     * Initiate MyFatoorah Configuration
     */
    public function __construct() {
        $this->mfConfig = [
            'apiKey'      => config('myfatoorah.api_key'),
            'isTest'      => config('myfatoorah.test_mode'),
            'countryCode' => config('myfatoorah.country_iso'),
        ];
    }

//-----------------------------------------------------------------------------------------------------------------------------------------

    /**
     * Redirect to MyFatoorah Invoice URL
     * Provide the index method with the order id and (payment method id or session id)
     *
     * @return Response
     */
    public function index() {
        // dd(request()->all());
        try {
            //For example: pmid=0 for MyFatoorah invoice or pmid=1 for Knet in test mode
            $paymentId = request('pmid') ?: 0;
            $sessionId = request()->query('sid');
            if (! is_string($sessionId) || $sessionId === '' || strlen($sessionId) > 255) {
                return response()->json(['IsSuccess' => false, 'Message' => 'Invalid payment session.'], 422);
            }

            // $orderId  = request('oid') ?: 147;
            $curlData = $this->getPayLoadData($sessionId);
            //dd($curlData);
            $mfObj   = new MyFatoorahPayment($this->mfConfig);
            $payment = $mfObj->getInvoiceURL($curlData, $paymentId, $curlData['CustomerReference'], null);

            return redirect($payment['invoiceURL']);
        } catch (Exception $ex) {
            report($ex);
            return response()->json(['IsSuccess' => 'false', 'Message' => 'Payment initiation is unavailable.']);
        }
    }

//-----------------------------------------------------------------------------------------------------------------------------------------

    /**
     * Example on how to map order data to MyFatoorah
     * You can get the data using the order object in your system
     * 
     * @param int|string $orderId
     * 
     * @return array
     */
    private function getPayLoadData($mf_session) {
        $callbackURL = route('myfatoorah.callback');

        //You can get the data using the order object in your system
        $order = Order::with('details.product', 'shipping_method')->where('mf_session', $mf_session)->where('status', 0)->first();
        if ($order === null) {
            throw new Exception('Payment session is unavailable.');
        }
        $invoiceItems = [];
        
        if($order->details){
            foreach($order->details as $info){
             $invoiceItems[] = array(
                 'ItemName' => $info->product?$info->product->name:"----",
                 'Quantity' => $info->qty,
                 'UnitPrice' => $info->price
             );   
            }
        }
        
        if($order->shipping_method){
             $ship = $order->shipping_method;
             $invoiceItems[] = array(
                 'ItemName' => "Shipping - ".$ship->name_en,
                 'Quantity' => 1,
                 'UnitPrice' => $ship->cost
             );   
            
        }
        
        //dd($invoiceItems);
        // $order = $this->getTestOrderData($orderId);
// dd($mf_session);
        return [
            'CustomerName'       => $order->fname ." ". $order->lname,
            'InvoiceValue'       => $order->total,
            'DisplayCurrencyIso' => 'KWD',
            'CustomerEmail'      => $order->email,
            'CallBackUrl'        => $callbackURL,
            'ErrorUrl'           => $callbackURL,
            'MobileCountryCode'  => '+965',
            'CustomerMobile'     => substr($order->phone,0,11),
            'Language'           => 'en',
            'CustomerReference'  => $order->id,
            'InvoiceItems'     => $invoiceItems,
            'SourceInfo'         => 'Laravel ' . app()::VERSION . ' - MyFatoorah Package ' . MYFATOORAH_LARAVEL_PACKAGE_VERSION
        ];
    }

//-----------------------------------------------------------------------------------------------------------------------------------------

    /**
     * Get MyFatoorah Payment Information
     * Provide the callback method with the paymentId
     * 
     * @return Response
     */
    public function callback(Request $request)
    {
        $paymentId = $request->query('paymentId');
        abort_unless(is_string($paymentId) && preg_match('/\A[A-Za-z0-9_-]{1,128}\z/', $paymentId), 422);

        try {
            $gateway = new MyFatoorahPaymentStatus($this->mfConfig);
            $invoice = $gateway->getPaymentStatus($paymentId, 'PaymentId');
        } catch (Exception $exception) {
            report($exception);

            return response()->json(['IsSuccess' => false, 'Message' => 'Payment status is unavailable.'], 502);
        }

        $reference = $invoice->CustomerReference ?? null;
        abort_unless(
            (is_int($reference) || is_string($reference))
                && preg_match('/\A[1-9][0-9]{0,18}\z/', (string) $reference),
            422
        );

        $order = Order::with('details', 'shipping_method')->findOrFail($reference);
        $status = $invoice->InvoiceStatus ?? null;
        abort_unless(is_string($status) && $status !== '', 422);

        if ($status === 'Paid' && (int) $order->status === 0) {
            // The legacy v2 library reports the display value as a KWD amount.
            $display = $invoice->InvoiceDisplayValue ?? null;
            abort_unless(
                $order->shipping_method && is_string($display)
                    && preg_match('/\A((?:[0-9]{1,3}(?:,[0-9]{3})+|[0-9]+)(?:\.[0-9]{1,3})?)\s+KWD\z/', trim($display), $amount)
                    && number_format((float) str_replace(',', '', $amount[1]), 3, '.', '')
                        === number_format($order->total, 3, '.', ''),
                422
            );

            // A second callback, including a late failed attempt, must not undo payment.
            Order::whereKey($order->getKey())->where('status', 0)->update(['status' => 1]);
        }

        session()->flash('success_message', $this->getTestMessage($status, $invoice->InvoiceError ?? ''));

        return redirect('/en/th/orders/'.$order->getKey());
    }

//-----------------------------------------------------------------------------------------------------------------------------------------

    /**
     * Example on how to Display the enabled gateways at your MyFatoorah account to be displayed on the checkout page
     * Provide the checkout method with the order id to display its total amount and currency
     * 
     * @return View
     */
    public function checkout(Request $request) {
        $request->validate([
            'fname' => 'required|string', 
            'lname' => 'required|string', 
            'email' => [
                'bail',
                'required',
                static function ($attribute, $value, $fail) use ($request) {
                    if ($request->attributes->get('email_contains_line_break')
                        || (is_string($value) && strpbrk($value, "\r\n") !== false)) {
                        $fail(__('validation.email', ['attribute' => $attribute]));
                    }
                },
                'email',
            ],
            'phone' => 'required|string',
            'address_1' => 'required|string',
            'company' => 'nullable|string',
            'country_id' => 'required|exists:shop_countries,id',
            'shipping_method_id' => 'required|exists:shop_shipping_methods,id',
            'address_2' => 'nullable|string',
            'city' => 'required|string',
            'postcode' => 'required|string',
        ]);
        
        $order = ShopOrderFacade::create($request);
        //dd($order);
        // try {
            //You can get the data using the order object in your system
            $orderId = $order->id;

            //You can replace this variable with customer Id in your system
            $customerId = $order->user_id;

            //You can use the user defined field if you want to save card
            $userDefinedField = config('myfatoorah.save_card') && $customerId ? "CK-$customerId" : '';

            //Get the enabled gateways at your MyFatoorah acount to be displayed on checkout page
            $mfObj = new MyFatoorahPaymentEmbedded($this->mfConfig);
            
            $paymentMethods = $mfObj->getCheckoutGateways($order->total, 'KWD', false);
            //dd($paymentMethods);
            // dd($paymentMethods);

            if (empty($paymentMethods['all'])) {
                throw new Exception('noPaymentGateways');
            }

            //Generate MyFatoorah session for embedded payment
            $mfSession = $mfObj->getEmbeddedSession($userDefinedField);
            $order->update(['mf_session' => $mfSession->SessionId]);   
            
                Mail::to($order->email)->send(new OrderSuccessMail($order,'customer'));
                Mail::to("i.ibrahim@styroq.com")->send(new OrderSuccessMail($order,'admin'));
                Mail::to("i.abbas@styroq.com")->send(new OrderSuccessMail($order,'admin'));
            //dd($order);
            // dd($mfSession->SessionId);
            
            //Get Environment url
            $isTest = $this->mfConfig['isTest'];
            $vcCode = $this->mfConfig['countryCode'];

            $countries = MyFatoorah::getMFCountries();
            $jsDomain  = ($isTest) ? $countries[$vcCode]['testPortal'] : $countries[$vcCode]['portal'];
            return view('myfatoorah.checkout', compact('mfSession', 'paymentMethods', 'jsDomain', 'userDefinedField'));
        // } catch (Exception $ex) {
        //     $exMessage = __('myfatoorah.' . $ex->getMessage());
        //     return view('myfatoorah.error', compact('exMessage'));
        // }
    }

//-----------------------------------------------------------------------------------------------------------------------------------------

    /**
     * Example on how the webhook is working when MyFatoorah try to notify your system about any transaction status update
     */
    public function webhook(Request $request) {
        try {
            //Validate webhook_secret_key
            $secretKey = config('myfatoorah.webhook_secret_key');
            if (empty($secretKey)) {
                return response(null, 404);
            }

            //Validate MyFatoorah-Signature
            $mfSignature = $request->header('MyFatoorah-Signature');
            if (empty($mfSignature)) {
                return response(null, 404);
            }

            //Validate input
            $body  = $request->getContent();
            $input = json_decode($body, true);
            if (! is_array($input['Data'] ?? null) || ! in_array($input['EventType'] ?? null, [1, '1'], true)) {
                return response(null, 404);
            }

            //Validate Signature
            $data = $input['Data'];
            foreach (['CustomerReference', 'InvoiceId', 'TransactionStatus'] as $field) {
                if (! isset($data[$field]) || ! is_scalar($data[$field])) {
                    return response(null, 404);
                }
            }

            if (! MyFatoorah::isSignatureValid($data, $secretKey, $mfSignature, 1)) {
                return response(null, 404);
            }

            //Update Transaction status on your system
            $result = $this->changeTransactionStatus($data);

            return response()->json($result);
        } catch (Exception $ex) {
            report($ex);
            return response()->json(['IsSuccess' => false, 'Message' => 'Payment notification could not be processed.']);
        }
    }

//-----------------------------------------------------------------------------------------------------------------------------------------
    private function changeTransactionStatus($inputData) {
        //1. Check if orderId is valid on your system.
        $orderId = $inputData['CustomerReference'];

        //2. Get MyFatoorah invoice id
        $invoiceId = $inputData['InvoiceId'];

        //3. Check order status at MyFatoorah side
        if ($inputData['TransactionStatus'] == 'SUCCESS') {
            $status = 'Paid';
            $error  = '';
        } else {
            $mfObj = new MyFatoorahPaymentStatus($this->mfConfig);
            $data  = $mfObj->getPaymentStatus($invoiceId, 'InvoiceId');

            $status = $data->InvoiceStatus;
            $error  = $data->InvoiceError;
        }

        $message = $this->getTestMessage($status, $error);

        //4. Update order transaction status on your system
        return ['IsSuccess' => true, 'Message' => $message, 'Data' => $inputData];
    }

//-----------------------------------------------------------------------------------------------------------------------------------------
    private function getTestOrderData($orderId) {
        return [
            'total'    => 15,
            'currency' => 'KWD'
        ];
    }

//-----------------------------------------------------------------------------------------------------------------------------------------
    private function getTestMessage($status, $error) {
        if ($status == 'Paid') {
            return 'Invoice is paid.';
        } else if ($status == 'Pending') {
            return 'Invoice is Pending Payment.';
        } else if ($status == 'Failed') {
            return 'Invoice is not paid due to ' . $error;
        } else if ($status == 'Expired') {
            return $error;
        }
    }

//-----------------------------------------------------------------------------------------------------------------------------------------
}
