<?php
use App\Http\Controllers\MyFatoorahController;
use App\Models\Shop\Order;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

require getcwd().'/vendor/autoload.php';
$app = require getcwd().'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
if (DB::connection()->getDatabaseName() !== 'styroq_disposable' || config('database.connections.mysql.host') !== '127.0.0.1') {
    throw new RuntimeException('Expected a disposable loopback database');
}
$migration = require database_path('migrations/2026_12_13_120000_add_payment_snapshot_to_shop_orders.php');
function check(bool $condition, string $message): void {
    if (!$condition) {
        throw new RuntimeException($message);
    }
}
$base = [
    'user_id' => 7, 'country_id' => 1, 'shipping_method_id' => 1, 'fname' => 'Fixture',
    'lname' => 'Customer', 'address_1' => 'Test', 'city' => 'Test', 'postcode' => '00000',
    'phone' => '00000000', 'email' => 'fixture@example.invalid',
];
$before = DB::table('shop_orders')->insertGetId($base);
$migration->up();
check(Order::findOrFail($before)->payment_amount === null, 'Legacy rows should not have guessed amounts');
$id = DB::table('shop_orders')->insertGetId($base + [
    'payment_shipping' => '2.000', 'payment_amount' => '12.345', 'payment_currency' => 'KWD',
    'mf_invoice_id' => '71001', 'mf_invoice_url' => 'https://portal.myfatoorah.com/fixture',
]);
try {
    DB::table('shop_orders')->insert($base + ['mf_invoice_id' => '71001']);
    throw new RuntimeException('Unique invoice was not enforced');
} catch (Illuminate\Database\QueryException $e) {
    check((int) $e->errorInfo[1] === 1062, 'Expected MySQL duplicate key');
}
DB::table('shop_shipping_methods')->insert(['id' => 1, 'name_en' => 'Fixture', 'name_ar' => 'Fixture', 'cost' => 99]);
$gateway = Mockery::mock('overload:MyFatoorah\Library\API\Payment\MyFatoorahPaymentStatus');
$invoice = (object) ['CustomerReference' => $id, 'InvoiceId' => '71001', 'InvoiceStatus' => 'Paid', 'InvoiceDisplayValue' => '12.345 KWD'];
$gateway->shouldReceive('getPaymentStatus')->with('fixture-payment', 'PaymentId')->andReturn($invoice);
$gateway->shouldReceive('getPaymentStatus')->with('71001', 'InvoiceId')->andReturn($invoice);
$controller = new MyFatoorahController();
$request = Request::create('/myfatoorah/callback?paymentId=fixture-payment');
check($controller->callback($request)->getStatusCode() === 302, 'Valid redirect expected');
check((int) Order::findOrFail($id)->status === 1, 'Snapshot amount should settle independently of current shipping');
config(['myfatoorah.webhook_secret_key' => 'synthetic-local-only']);
$event = ['EventType'=>1,'Data'=>['CustomerReference'=>$id,'InvoiceId'=>71001,'TransactionStatus'=>'SUCCESS']];
$signature = base64_encode(hash_hmac('sha256', 'CustomerReference='.$id.',InvoiceId=71001,TransactionStatus=SUCCESS', 'synthetic-local-only', true));
$notification = Request::create('/myfatoorah/webhook','POST',[],[],[],['HTTP_MYFATOORAH_SIGNATURE'=>$signature],json_encode($event));
check($controller->webhook($notification)->getContent() === '{"IsSuccess":true}', 'Webhook should reconcile without exposing event data');
$invoice->InvoiceStatus = 'Failed';
$controller->callback($request);
check((int) Order::findOrFail($id)->status === 1, 'Late failure must not undo a settlement');
$invoice->InvoiceStatus = 'Paid';
$invoice->InvoiceId = '71002';
try {
    $controller->callback($request);
    throw new RuntimeException('Unassociated invoice should never reconcile');
} catch (Symfony\Component\HttpKernel\Exception\HttpException $e) {
    check($e->getStatusCode() === 422, 'Expected mismatch rejection');
}
$migration->down();
check(! Illuminate\Support\Facades\Schema::hasColumn('shop_orders', 'mf_invoice_id'), 'Rollback should remove the new columns');
check((int) Order::findOrFail($id)->status === 1, 'Rollback must preserve the order');
echo "PASS: migration up/down, legacy preservation, unique invoice, settlement, webhook replay, late failure, association mismatch\n";
