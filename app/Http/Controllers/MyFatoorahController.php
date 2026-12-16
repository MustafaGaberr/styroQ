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
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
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
    public function index(Request $request)
    {
        $sessionId = $request->query('sid');
        $method = $request->query('pmid', '0');
        abort_unless(is_string($sessionId) && $sessionId !== '' && strlen($sessionId) <= 255, 422);
        abort_unless(is_string($method) && preg_match('/\\A[0-9]{1,9}\\z/', $method), 422);

        $order = Order::with('details.product', 'shipping_method')->where('mf_session', $sessionId)
            ->where('user_id', $request->user('web')->id)->firstOrFail();
        abort_unless((int) $order->status === 0 && $order->payment_amount !== null, 409);
        if ($order->mf_invoice_url) {
            return $this->redirectToInvoice($order->mf_invoice_url);
        }

        // The v2 create endpoint has no verified idempotency key. Never reissue after an ambiguous response.
        $claimed = Order::whereKey($order->id)->where('status', 0)
            ->whereNull('mf_invoice_started_at')->update(['mf_invoice_started_at' => now()]);
        if (! $claimed) {
            $order->refresh();
            abort_unless((int) $order->status === 0 && $order->mf_invoice_url, 409);

            return $this->redirectToInvoice($order->mf_invoice_url);
        }

        try {
            $gateway = new MyFatoorahPayment($this->mfConfig);
            $payment = $gateway->getInvoiceURL($this->invoicePayload($order), (int) $method, $order->id,
                (int) $method === 0 ? $sessionId : null);
            $invoiceId = $payment['invoiceId'] ?? null;
            $url = $payment['invoiceURL'] ?? null;
            if (! $this->validInvoiceId($invoiceId) || ! $this->validInvoiceUrl($url)) {
                throw new Exception('Invalid payment initiation response.');
            }

            $order->update(['mf_invoice_id' => (string) $invoiceId, 'mf_invoice_url' => $url]);

            return $this->redirectToInvoice($url);
        } catch (Exception $exception) {
            report($exception);

            return response()->json(['IsSuccess' => false, 'Message' => 'Payment initiation is unavailable.'], 502);
        }
    }

    private function invoicePayload(Order $order): array
    {
        $callback = rtrim(config('app.url'), '/').route('myfatoorah.callback', [], false);
        $items = [];
        foreach ($order->details as $detail) {
            $items[] = [
                'ItemName' => $detail->product?->name ?? '----',
                'Quantity' => $detail->qty,
                'UnitPrice' => $detail->price,
            ];
        }

        if ((float) $order->payment_shipping > 0) {
            $items[] = [
                'ItemName' => 'Shipping - '.($order->shipping_method?->name_en ?? ''),
                'Quantity' => 1,
                'UnitPrice' => $order->payment_shipping,
            ];
        }

        return [
            'CustomerName' => $order->fname.' '.$order->lname,
            'InvoiceValue' => $order->payment_amount,
            'DisplayCurrencyIso' => $order->payment_currency,
            'CustomerEmail' => $order->email,
            'CallBackUrl' => $callback,
            'ErrorUrl' => $callback,
            'MobileCountryCode' => '+965',
            'CustomerMobile' => substr($order->phone, 0, 11),
            'Language' => 'en',
            'CustomerReference' => $order->id,
            'InvoiceItems' => $items,
            'SourceInfo' => 'Laravel '.app()::VERSION.' - MyFatoorah Package '.MYFATOORAH_LARAVEL_PACKAGE_VERSION,
        ];
    }

    private function validInvoiceUrl(mixed $url): bool
    {
        if (! is_string($url) || ! filter_var($url, FILTER_VALIDATE_URL) || str_contains($url, chr(92))) {
            return false;
        }
        $parts = parse_url($url);
        $host = strtolower($parts['host'] ?? '');

        return ($parts['scheme'] ?? null) === 'https'
            && ! isset($parts['user']) && ! isset($parts['pass'])
            && ($parts['port'] ?? 443) === 443
            && ($host === 'myfatoorah.com' || str_ends_with($host, '.myfatoorah.com'));
    }

    private function redirectToInvoice(string $url)
    {
        abort_unless($this->validInvoiceUrl($url), 502);

        return redirect()->away($url, 302, ['Cache-Control' => 'private, no-store']);
    }

    private function validInvoiceId(mixed $id): bool
    {
        return (is_int($id) || is_string($id)) && preg_match('/\\A[1-9][0-9]{0,63}\\z/', (string) $id) === 1;
    }

    public function callback(Request $request)
    {
        $paymentId = $request->query('paymentId');
        abort_unless(is_string($paymentId) && preg_match('/\\A[A-Za-z0-9_-]{1,128}\\z/', $paymentId), 422);

        try {
            $gateway = new MyFatoorahPaymentStatus($this->mfConfig);
            $invoice = $gateway->getPaymentStatus($paymentId, 'PaymentId');
        } catch (Exception $exception) {
            report($exception);

            return response()->json(['IsSuccess' => false, 'Message' => 'Payment status is unavailable.'], 502);
        }

        $order = $this->reconcile($invoice);

        return redirect('/en/th/orders/'.$order->id, 302, ['Cache-Control' => 'private, no-store']);
    }

    private function minorUnits(string $amount): string
    {
        [$units, $fraction] = array_pad(explode('.', str_replace(',', '', $amount), 2), 2, '');

        return ltrim($units.str_pad($fraction, 3, '0'), '0');
    }

    public function resume(Request $request, Order $order)
    {
        abort_unless((string) $order->user_id === (string) $request->user('web')->id, 404);
        abort_unless((int) $order->status === 0 && $order->mf_invoice_url, 409);

        return $this->redirectToInvoice($order->mf_invoice_url);
    }

    private function reconcile(object $invoice): Order
    {
        $reference = $invoice->CustomerReference ?? null;
        abort_unless($this->validInvoiceId($reference) && strlen((string) $reference) <= 19, 422);
        $order = Order::findOrFail($reference);
        $status = $invoice->InvoiceStatus ?? null;
        abort_unless(is_string($status) && $status !== '', 422);

        if ($order->payment_amount !== null) {
            abort_if($order->mf_invoice_id === null, 409);
            abort_unless($this->validInvoiceId($invoice->InvoiceId ?? null)
                && $order->mf_invoice_id === (string) $invoice->InvoiceId, 422);
        } else {
            abort_unless(config('myfatoorah.allow_legacy_payment_return'), 409);
        }

        if ($status === 'Paid' && (int) $order->status === 0) {
            $display = $invoice->InvoiceDisplayValue ?? null;
            $currency = $order->payment_currency ?? 'KWD';
            $amount = $order->payment_amount;
            if ($amount === null) {
                abort_unless($order->shipping_method, 422);
                $amount = number_format($order->total, 3, '.', '');
            }
            abort_unless(
                is_string($display)
                    && preg_match('/\\A((?:[0-9]{1,3}(?:,[0-9]{3})+|[0-9]+)(?:\\.[0-9]{1,3})?)\\s+([A-Z]{3}|KD)\\z/', trim($display), $parts),
                422
            );

            $invoiceCurrency = $parts[2];
            if ($invoiceCurrency === 'KD') {
                // GetPaymentStatus uses KD as the display label for Kuwaiti invoices.
                abort_unless($this->mfConfig['countryCode'] === 'KWT', 422);
                $invoiceCurrency = 'KWD';
            }

            abort_unless(
                $invoiceCurrency === $currency && $this->minorUnits($parts[1]) === $this->minorUnits($amount),
                422
            );

            Order::whereKey($order->id)->where('status', 0)->update(['status' => 1]);
        }

        return $order;
    }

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
                'string',
                'max:254',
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
            'country_id' => ['bail', 'required', 'regex:/\\A[1-9][0-9]{0,18}\\z/', 'exists:shop_countries,id'],
            'shipping_method_id' => ['bail', 'required', 'regex:/\\A[1-9][0-9]{0,18}\\z/', 'exists:shop_shipping_methods,id'],
            'address_2' => 'nullable|string',
            'city' => 'required|string',
            'postcode' => 'required|string',
        ]);
        
        try {
            [$order, $mfSession, $paymentMethods, $jsDomain, $userDefinedField] = DB::transaction(function () use ($request) {
                $order = ShopOrderFacade::create($request);
                $userDefinedField = config('myfatoorah.save_card') ? 'CK-'.$order->user_id : '';
                $gateway = new MyFatoorahPaymentEmbedded($this->mfConfig);
                $paymentMethods = $gateway->getCheckoutGateways($order->total, $order->payment_currency, false);
                if (empty($paymentMethods['all'])) {
                    throw new Exception('No payment gateways are available.');
                }
                $mfSession = $gateway->getEmbeddedSession($userDefinedField);
                if (! is_string($mfSession->SessionId ?? null) || $mfSession->SessionId === ''
                    || strlen($mfSession->SessionId) > 255) {
                    throw new Exception('Invalid payment session response.');
                }
                $order->update(['mf_session' => $mfSession->SessionId]);

                $countries = MyFatoorah::getMFCountries();
                $country = $countries[$this->mfConfig['countryCode']] ?? [];
                $jsDomain = $country[$this->mfConfig['isTest'] ? 'testPortal' : 'portal'] ?? null;
                if (! is_string($jsDomain) || $jsDomain === '') {
                    throw new Exception('Payment portal is unavailable.');
                }

                return [$order, $mfSession, $paymentMethods, $jsDomain, $userDefinedField];
            });
        } catch (HttpExceptionInterface $exception) {
            throw $exception;
        } catch (Exception $exception) {
            report($exception);

            return redirect()->route('web.cart.index')->withErrors(['payment' => 'Payment is temporarily unavailable.']);
        }

        // These notices confirm order placement. Payment returns never resend them.
        foreach ([
            [$order->email, 'customer'],
            ['i.ibrahim@styroq.com', 'admin'],
            ['i.abbas@styroq.com', 'admin'],
        ] as [$recipient, $type]) {
            try {
                Mail::to($recipient)->send(new OrderSuccessMail($order, $type));
            } catch (Exception $exception) {
                report($exception);
            }
        }

        return view('myfatoorah.checkout', compact('mfSession', 'paymentMethods', 'jsDomain', 'userDefinedField'));
    }

    /**
     * Example on how the webhook is working when MyFatoorah try to notify your system about any transaction status update
     */
    public function webhook(Request $request)
    {
        $secret = config('myfatoorah.webhook_secret_key');
        $signature = $request->header('MyFatoorah-Signature');
        $event = json_decode($request->getContent(), true);
        $data = $event['Data'] ?? null;
        abort_unless($secret && $signature && is_array($data)
            && in_array($event['EventType'] ?? null, [1, '1'], true)
            && $this->validInvoiceId($data['InvoiceId'] ?? null)
            && $this->validInvoiceId($data['CustomerReference'] ?? null)
            && is_string($data['TransactionStatus'] ?? null)
            && MyFatoorah::isSignatureValid($data, $secret, $signature, 1), 404);

        $order = Order::findOrFail($data['CustomerReference']);
        abort_if($order->mf_invoice_id === null, 409);
        abort_unless($order->mf_invoice_id === (string) $data['InvoiceId'], 422);

        try {
            $gateway = new MyFatoorahPaymentStatus($this->mfConfig);
            $invoice = $gateway->getPaymentStatus($order->mf_invoice_id, 'InvoiceId');
        } catch (Exception $exception) {
            report($exception);

            return response()->json(['IsSuccess' => false], 502);
        }

        abort_unless((string) ($invoice->CustomerReference ?? '') === (string) $order->id, 422);
        $this->reconcile($invoice);

        return response()->json(['IsSuccess' => true]);
    }
}
