<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Shop\Order;
use App\Models\User;
use App\Services\OrderPaymentReconciliationService;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Bootstrap\LoadConfiguration;
use Illuminate\Foundation\Bootstrap\SetRequestForConsole;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\View;
use League\OAuth2\Server\ResourceServer;
use Mockery;
use Monolog\Handler\NullHandler;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use RuntimeException;
use Tests\TestCase;

#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
class AdminOrderLifecycleTest extends TestCase
{
    public function createApplication()
    {
        $app = require __DIR__.'/../../bootstrap/app.php';
        $app->afterBootstrapping(LoadConfiguration::class, function ($app) {
            $app['config']->set([
                'app.key' => 'base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA=',
                'app.url' => 'http://localhost',
                'app.debug' => false,
                'database.default' => 'sqlite',
                'database.connections.sqlite.url' => null,
                'database.connections.sqlite.database' => ':memory:',
                'session.driver' => 'array',
                'cache.default' => 'array',
                'debugbar.enabled' => false,
                'logging.default' => 'null',
                'logging.channels.json' => ['driver' => 'monolog', 'handler' => NullHandler::class],
                'myfatoorah.api_key' => 'test-key-never-sent',
                'myfatoorah.test_mode' => true,
                'myfatoorah.country_iso' => 'KWT',
                'myfatoorah.allow_legacy_payment_return' => false,
            ]);
        });
        $app->afterBootstrapping(SetRequestForConsole::class, function ($app) {
            $app->instance('request', Request::create('http://localhost/en'));
        });
        $app->make(Kernel::class)->bootstrap();

        return $app;
    }

    public function test_migration_backfills_legacy_fulfillment_status_without_inventing_payment_info(): void
    {
        $this->setUpSchema(includeLegacy: true);

        $delivered = Order::findOrFail(10);
        $cancelled = Order::findOrFail(11);
        $pending = Order::findOrFail(12);

        $this->assertSame(2, (int) $delivered->status);
        $this->assertSame('delivered', $delivered->fulfillment_status);
        $this->assertSame('legacy_unknown', $delivered->payment_state);
        $this->assertNull($delivered->payment_amount);
        $this->assertNull($delivered->mf_invoice_id);

        $this->assertSame(3, (int) $cancelled->status);
        $this->assertSame('cancelled', $cancelled->fulfillment_status);
        $this->assertSame('legacy_unknown', $cancelled->payment_state);
        $this->assertNull($cancelled->payment_amount);

        $this->assertSame(0, (int) $pending->status);
        $this->assertSame('open', $pending->fulfillment_status);
        $this->assertSame('pending', $pending->payment_state);
    }

    public function test_admin_can_cancel_and_deliver_orders_without_altering_verified_payment_status(): void
    {
        [$admin] = $this->setUpSchema();
        $paidOrder = $this->createOrder(['id' => 101, 'status' => 1, 'payment_amount' => '5.000', 'payment_shipping' => '1.000', 'mf_invoice_id' => '900101', 'mf_last_status' => 'Paid']);
        $unpaidOrder = $this->createOrder(['id' => 102, 'status' => 0, 'payment_amount' => '3.100', 'payment_shipping' => '3.000', 'mf_invoice_id' => '900102']);

        // Cancel paid order via fulfillment_status (English)
        $resCancelPaid = $this->actingAs($admin, 'api')
            ->withHeader('Accept-Language', 'en')
            ->putJson('/api/orders/'.$paidOrder->id, ['fulfillment_status' => 'cancelled']);
        $resCancelPaid->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('order.status', 1)
            ->assertJsonPath('order.payment_state', 'paid')
            ->assertJsonPath('order.fulfillment_status', 'cancelled');
        $this->assertStringContainsString('not marked refunded or unpaid', $resCancelPaid->json('message'));

        // Deliver paid order via legacy status=2 (Arabic)
        $resDeliverPaid = $this->actingAs($admin, 'api')
            ->withHeader('Accept-Language', 'ar')
            ->putJson('/api/orders/'.$paidOrder->id, ['status' => 2]);
        $resDeliverPaid->assertOk()
            ->assertJsonPath('order.status', 1)
            ->assertJsonPath('order.fulfillment_status', 'delivered');
        $this->assertStringContainsString('تم تعيين الطلب', $resDeliverPaid->json('message'));

        // Cancel unpaid order via legacy status=3 (previously HTTP 422!)
        $resCancelUnpaid = $this->actingAs($admin, 'api')
            ->withHeader('Accept-Language', 'ar')
            ->putJson('/api/orders/'.$unpaidOrder->id, ['status' => 3]);
        $resCancelUnpaid->assertOk()
            ->assertJsonPath('order.status', 0)
            ->assertJsonPath('order.fulfillment_status', 'cancelled');
    }

    public function test_manual_paid_transition_and_reverting_paid_order_are_rejected_with_bilingual_messages(): void
    {
        [$admin] = $this->setUpSchema();
        $unpaid = $this->createOrder(['id' => 103, 'status' => 0, 'payment_amount' => '3.100', 'mf_invoice_id' => '900103']);
        $paid = $this->createOrder(['id' => 104, 'status' => 1, 'payment_amount' => '3.100', 'mf_invoice_id' => '900104', 'mf_last_status' => 'Paid']);

        $resPaidEn = $this->actingAs($admin, 'api')
            ->withHeader('Accept-Language', 'en')
            ->putJson('/api/orders/'.$unpaid->id, ['status' => 1]);
        $resPaidEn->assertStatus(409)->assertJsonPath('success', false);
        $this->assertStringContainsString('Reconcile Payment', $resPaidEn->json('message'));
        $this->assertNotEmpty($resPaidEn->json('message_ar'));
        $this->assertSame(0, (int) $unpaid->fresh()->status);

        $resPaidAr = $this->actingAs($admin, 'api')
            ->withHeader('Accept-Language', 'ar')
            ->putJson('/api/orders/'.$unpaid->id, ['status' => 1]);
        $resPaidAr->assertStatus(409);
        $this->assertStringContainsString('MyFatoorah', $resPaidAr->json('message'));

        $resRevert = $this->actingAs($admin, 'api')
            ->withHeader('Accept-Language', 'en')
            ->putJson('/api/orders/'.$paid->id, ['status' => 0]);
        $resRevert->assertStatus(409);
        $this->assertSame(1, (int) $paid->fresh()->status);
    }

    public function test_admin_reconciliation_handles_paid_failed_expired_mismatch_and_transient_errors(): void
    {
        [$admin] = $this->setUpSchema();
        $orderPaid = $this->createOrder(['id' => 201, 'status' => 0, 'payment_amount' => '3.100', 'mf_invoice_id' => '241667201']);
        $orderFailed = $this->createOrder(['id' => 202, 'status' => 0, 'payment_amount' => '3.100', 'mf_invoice_id' => '241667202', 'mf_invoice_url' => 'https://demo.myfatoorah.com/pay/202']);
        $orderExpired = $this->createOrder(['id' => 203, 'status' => 0, 'payment_amount' => '3.100', 'mf_invoice_id' => '241667203']);
        $orderMismatch = $this->createOrder(['id' => 204, 'status' => 0, 'payment_amount' => '3.100', 'mf_invoice_id' => '241667204']);
        $orderTimeout = $this->createOrder(['id' => 205, 'status' => 0, 'payment_amount' => '3.100', 'mf_invoice_id' => '241667205']);

        $this->bindFakeGateway([
            '241667201' => (object) ['InvoiceId' => '241667201', 'CustomerReference' => '201', 'InvoiceStatus' => 'Paid', 'InvoiceDisplayValue' => '3.100 KD'],
            '241667202' => (object) ['InvoiceId' => '241667202', 'CustomerReference' => '202', 'InvoiceStatus' => 'Failed', 'InvoiceDisplayValue' => '3.100 KD', 'ExpiryDate' => now()->addDays(2)->format('F j, Y')],
            '241667203' => (object) ['InvoiceId' => '241667203', 'CustomerReference' => '203', 'InvoiceStatus' => 'Expired', 'InvoiceDisplayValue' => '3.100 KD', 'ExpiryDate' => now()->subDay()->format('F j, Y')],
            '241667204' => (object) ['InvoiceId' => '241667204', 'CustomerReference' => '204', 'InvoiceStatus' => 'Paid', 'InvoiceDisplayValue' => '1.000 KD'],
            '241667205' => new RuntimeException('Connection timed out'),
        ]);

        // Paid
        $this->actingAs($admin, 'api')->postJson('/api/orders/'.$orderPaid->id.'/reconcile')
            ->assertOk()
            ->assertJsonPath('gateway_status', 'Paid')
            ->assertJsonPath('order.status', 1)
            ->assertJsonPath('order.payment_state', 'paid');

        // Idempotent repeat on already-paid order
        $this->actingAs($admin, 'api')->postJson('/api/orders/'.$orderPaid->id.'/reconcile')
            ->assertOk()
            ->assertJsonPath('order.status', 1);

        // Failed before expiry preserves retry eligibility
        $this->actingAs($admin, 'api')->postJson('/api/orders/'.$orderFailed->id.'/reconcile')
            ->assertOk()
            ->assertJsonPath('gateway_status', 'Failed')
            ->assertJsonPath('order.status', 0)
            ->assertJsonPath('order.payment_state', 'failed')
            ->assertJsonPath('order.can_delete', false);
        $this->assertNotNull($orderFailed->fresh()->mf_invoice_url);

        // Expired
        $this->actingAs($admin, 'api')->postJson('/api/orders/'.$orderExpired->id.'/reconcile')
            ->assertOk()
            ->assertJsonPath('gateway_status', 'Expired')
            ->assertJsonPath('order.status', 0)
            ->assertJsonPath('order.payment_state', 'expired')
            ->assertJsonPath('order.can_delete', true);

        // Mismatched amount rejected 422
        $this->actingAs($admin, 'api')->postJson('/api/orders/'.$orderMismatch->id.'/reconcile')
            ->assertStatus(422);
        $this->assertSame(0, (int) $orderMismatch->fresh()->status);

        // Transient timeout returns 502 and does NOT mark Failed
        $this->actingAs($admin, 'api')->postJson('/api/orders/'.$orderTimeout->id.'/reconcile')
            ->assertStatus(502);
        $freshTimeout = $orderTimeout->fresh();
        $this->assertSame(0, (int) $freshTimeout->status);
        $this->assertNull($freshTimeout->mf_last_status);
        $this->assertSame('pending', $freshTimeout->payment_state);
    }

    public function test_scheduled_command_reconciles_pending_orders_handles_timeouts_and_prevents_overlap(): void
    {
        $this->setUpSchema();

        $paid = $this->createOrder(['id' => 301, 'status' => 0, 'payment_amount' => '3.100', 'mf_invoice_id' => '333301', 'mf_invoice_started_at' => now()->subMinutes(10)]);
        $failed = $this->createOrder(['id' => 302, 'status' => 0, 'payment_amount' => '3.100', 'mf_invoice_id' => '333302', 'mf_invoice_started_at' => now()->subMinutes(10)]);
        $expired = $this->createOrder(['id' => 303, 'status' => 0, 'payment_amount' => '3.100', 'mf_invoice_id' => '333303', 'mf_invoice_started_at' => now()->subMinutes(10)]);
        $cancelled = $this->createOrder(['id' => 304, 'status' => 0, 'payment_amount' => '3.100', 'mf_invoice_id' => '333304', 'mf_invoice_started_at' => now()->subMinutes(10)]);
        $transient = $this->createOrder(['id' => 305, 'status' => 0, 'payment_amount' => '3.100', 'mf_invoice_id' => '333305', 'mf_invoice_started_at' => now()->subMinutes(10)]);

        $this->bindFakeGateway([
            '333301' => (object) ['InvoiceId' => '333301', 'CustomerReference' => '301', 'InvoiceStatus' => 'Paid', 'InvoiceDisplayValue' => '3.100 KD'],
            '333302' => (object) ['InvoiceId' => '333302', 'CustomerReference' => '302', 'InvoiceStatus' => 'Failed', 'InvoiceDisplayValue' => '3.100 KD', 'ExpiryDate' => now()->addDays(2)->toDateTimeString()],
            '333303' => (object) ['InvoiceId' => '333303', 'CustomerReference' => '303', 'InvoiceStatus' => 'Expired', 'InvoiceDisplayValue' => '3.100 KD'],
            '333304' => (object) ['InvoiceId' => '333304', 'CustomerReference' => '304', 'InvoiceStatus' => 'Canceled', 'InvoiceDisplayValue' => '3.100 KD'],
            '333305' => new RuntimeException('Gateway unreachable'),
        ]);

        // Overlap lock skips execution
        $lock = Cache::lock('orders:reconcile-pending', 600);
        $this->assertTrue($lock->get());
        Artisan::call('orders:reconcile-pending', ['--limit' => 10, '--min-age' => 1]);
        $this->assertNull($paid->fresh()->mf_verified_at);
        $lock->release();

        // Real run reconciles all eligible orders
        Artisan::call('orders:reconcile-pending', ['--limit' => 10, '--min-age' => 1]);

        $this->assertSame(1, (int) $paid->fresh()->status);
        $this->assertSame('failed', $failed->fresh()->payment_state);
        $this->assertSame('expired', $expired->fresh()->payment_state);
        $this->assertSame('cancelled', $cancelled->fresh()->payment_state);

        // Transient error does NOT mark order Failed
        $this->assertSame('pending', $transient->fresh()->payment_state);
        $this->assertNull($transient->fresh()->mf_last_status);
    }

    public function test_safe_delete_vs_archive_restore_rules_and_concurrent_paid_protection(): void
    {
        [$admin] = $this->setUpSchema();

        $noInvoice = $this->createOrder(['id' => 401, 'status' => 0, 'payment_amount' => '3.100']);
        $uncertain = $this->createOrder(['id' => 402, 'status' => 0, 'payment_amount' => '3.100', 'mf_invoice_started_at' => now()->subMinutes(5)]);
        $failedActive = $this->createOrder(['id' => 403, 'status' => 0, 'payment_amount' => '3.100', 'mf_invoice_id' => '444403']);
        $expired = $this->createOrder(['id' => 404, 'status' => 0, 'payment_amount' => '3.100', 'mf_invoice_id' => '444404']);
        $turnsPaid = $this->createOrder(['id' => 405, 'status' => 0, 'payment_amount' => '3.100', 'mf_invoice_id' => '444405']);
        $paid = $this->createOrder(['id' => 406, 'status' => 1, 'payment_amount' => '3.100', 'mf_invoice_id' => '444406', 'mf_last_status' => 'Paid']);

        $this->bindFakeGateway([
            '444403' => (object) ['InvoiceId' => '444403', 'CustomerReference' => '403', 'InvoiceStatus' => 'Failed', 'InvoiceDisplayValue' => '3.100 KD', 'ExpiryDate' => now()->addDays(2)->format('F j, Y')],
            '444404' => (object) ['InvoiceId' => '444404', 'CustomerReference' => '404', 'InvoiceStatus' => 'Expired', 'InvoiceDisplayValue' => '3.100 KD', 'ExpiryDate' => now()->subDay()->format('F j, Y')],
            '444405' => (object) ['InvoiceId' => '444405', 'CustomerReference' => '405', 'InvoiceStatus' => 'Paid', 'InvoiceDisplayValue' => '3.100 KD'],
        ]);

        // No-invoice unpaid order can be deleted along with details
        $this->actingAs($admin, 'api')->deleteJson('/api/orders/'.$noInvoice->id)->assertOk();
        $this->assertDatabaseMissing('shop_orders', ['id' => 401]);
        $this->assertDatabaseMissing('shop_order_details', ['order_id' => 401]);

        // Uncertain gateway initiation blocked 409
        $this->actingAs($admin, 'api')->withHeader('Accept-Language', 'ar')->deleteJson('/api/orders/'.$uncertain->id)
            ->assertStatus(409);
        $this->assertDatabaseHas('shop_orders', ['id' => 402]);

        // Failed but non-expired invoice blocked 409 (Order #137 scenario)
        $this->actingAs($admin, 'api')->withHeader('Accept-Language', 'en')->deleteJson('/api/orders/'.$failedActive->id)
            ->assertStatus(409);
        $this->assertDatabaseHas('shop_orders', ['id' => 403]);

        // Expired invoice confirmed by gateway can be deleted safely
        $this->actingAs($admin, 'api')->deleteJson('/api/orders/'.$expired->id)->assertOk();
        $this->assertDatabaseMissing('shop_orders', ['id' => 404]);

        // Concurrent payment: order turns Paid during delete check -> blocked 409 AND updated to Paid
        $this->actingAs($admin, 'api')->deleteJson('/api/orders/'.$turnsPaid->id)->assertStatus(409);
        $this->assertDatabaseHas('shop_orders', ['id' => 405, 'status' => 1]);

        // Paid order cannot be deleted, but can be archived and restored
        $this->actingAs($admin, 'api')->deleteJson('/api/orders/'.$paid->id)->assertStatus(409);
        $this->actingAs($admin, 'api')->postJson('/api/orders/'.$paid->id.'/archive')->assertOk()
            ->assertJsonPath('order.is_archived', true);

        // Active filter excludes archived, archived filter includes it
        $activeIds = collect($this->actingAs($admin, 'api')->getJson('/api/orders?filter[archived]=active')->json('success.orders.data'))->pluck('id')->all();
        $archivedIds = collect($this->actingAs($admin, 'api')->getJson('/api/orders?filter[archived]=archived')->json('success.orders.data'))->pluck('id')->all();
        $this->assertNotContains(406, $activeIds);
        $this->assertContains(406, $archivedIds);

        // Editing archived order blocked until restored
        $this->actingAs($admin, 'api')->putJson('/api/orders/'.$paid->id, ['fulfillment_status' => 'cancelled'])->assertStatus(409);

        $this->actingAs($admin, 'api')->postJson('/api/orders/'.$paid->id.'/restore')->assertOk()
            ->assertJsonPath('order.is_archived', false);
        $this->assertDatabaseHas('shop_orders', ['id' => 406, 'status' => 1, 'mf_invoice_id' => '444406']);
    }

    public function test_cancelled_or_archived_order_blocks_resume_and_handles_late_paid_callback_consistently(): void
    {
        [$admin, $buyer] = $this->setUpSchema();
        $order = $this->createOrder([
            'id' => 501,
            'user_id' => $buyer->id,
            'status' => 0,
            'fulfillment_status' => 'cancelled',
            'payment_amount' => '3.100',
            'mf_invoice_id' => '555501',
            'mf_invoice_url' => 'https://demo.myfatoorah.com/pay/501',
            'mf_session' => 'sess-501',
        ]);

        // Resume payment & payment initiation blocked for cancelled order
        $this->actingAs($buyer, 'web')->get('/en/th/orders/'.$order->id.'/resume-payment')->assertStatus(409);
        $this->actingAs($buyer, 'web')->get('/myfatoorah?sid=sess-501&pmid=0')->assertStatus(409);

        // Late verified Paid callback records payment truthfully while preserving cancelled fulfillment status
        $this->bindFakeGateway([
            'pay-501' => (object) ['InvoiceId' => '555501', 'CustomerReference' => '501', 'InvoiceStatus' => 'Paid', 'InvoiceDisplayValue' => '3.100 KD'],
        ]);
        $this->get('/myfatoorah/callback?paymentId=pay-501')->assertRedirect('/en/th/orders/501');

        $fresh = $order->fresh();
        $this->assertSame(1, (int) $fresh->status);
        $this->assertSame('paid', $fresh->payment_state);
        $this->assertSame('cancelled', $fresh->fulfillment_status);

        // Receipt accurately shows Paid AND Cancelled
        $receipt = $this->actingAs($buyer, 'web')->get('/en/th/orders/'.$order->id);
        $receipt->assertOk();
        $receipt->assertSee('Paid');
        $receipt->assertSee('Cancelled');
        $receipt->assertDontSee('Resume payment');
    }

    /**
     * @param  array<string, object|\Throwable>  $responses
     */
    private function bindFakeGateway(array $responses): void
    {
        $this->app->bind(OrderPaymentReconciliationService::class, function () use ($responses) {
            return new OrderPaymentReconciliationService(function (string $key) use ($responses) {
                $entry = $responses[$key] ?? null;
                if ($entry instanceof \Throwable) {
                    throw $entry;
                }
                if ($entry === null) {
                    throw new RuntimeException('Unexpected invoice key: '.$key);
                }

                return $entry;
            });
        });
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function createOrder(array $overrides = []): Order
    {
        $id = $overrides['id'] ?? null;
        $order = Order::create(array_merge([
            'user_id' => 7,
            'country_id' => 1,
            'shipping_method_id' => 1,
            'status' => 0,
            'fulfillment_status' => 'open',
            'fname' => 'Test',
            'lname' => 'Buyer',
            'address_1' => 'Street 1',
            'city' => 'Kuwait',
            'postcode' => '12345',
            'phone' => '55555555',
            'email' => 'buyer@example.test',
            'payment_currency' => 'KWD',
            'payment_shipping' => '3.000',
            'payment_amount' => '3.100',
        ], $overrides));

        DB::table('shop_order_details')->insert([
            'order_id' => $id ?? $order->id,
            'product_id' => 1,
            'price' => 0.100,
            'qty' => 1,
        ]);

        return $order->fresh();
    }

    /**
     * @return array{0: Admin, 1: User}
     */
    private function setUpSchema(bool $includeLegacy = false): array
    {
        $this->app->instance(ResourceServer::class, Mockery::mock(ResourceServer::class));
        DB::purge('sqlite');

        DB::statement('CREATE TABLE admins (id INTEGER PRIMARY KEY, name TEXT, email TEXT, password TEXT, created_at TEXT, updated_at TEXT)');
        DB::statement('CREATE TABLE users (id INTEGER PRIMARY KEY, name TEXT, email TEXT, password TEXT, created_at TEXT, updated_at TEXT)');
        DB::statement('CREATE TABLE shop_countries (id INTEGER PRIMARY KEY, name_en TEXT, name_ar TEXT)');
        DB::statement('CREATE TABLE shop_shipping_methods (id INTEGER PRIMARY KEY, name_en TEXT, name_ar TEXT, cost NUMERIC)');
        DB::statement('CREATE TABLE shop_products (id INTEGER PRIMARY KEY, name_en TEXT, name_ar TEXT, image TEXT, price NUMERIC, discount NUMERIC)');
        DB::statement('CREATE TABLE shop_carts (id INTEGER PRIMARY KEY AUTOINCREMENT, user_id INTEGER, product_id INTEGER, qty INTEGER)');
        DB::statement('CREATE TABLE shop_order_details (id INTEGER PRIMARY KEY AUTOINCREMENT, order_id INTEGER, product_id INTEGER, price NUMERIC, qty INTEGER)');
        DB::statement('CREATE TABLE shop_orders (id INTEGER PRIMARY KEY, user_id INTEGER, country_id INTEGER, shipping_method_id INTEGER, status INTEGER DEFAULT 0, fname TEXT, lname TEXT, address_1 TEXT, address_2 TEXT, city TEXT, postcode TEXT, phone TEXT, email TEXT, company TEXT, notes TEXT, mf_session TEXT, created_at TEXT, updated_at TEXT)');

        (require database_path('migrations/2026_12_13_120000_add_payment_snapshot_to_shop_orders.php'))->up();

        DB::table('admins')->insert(['id' => 1, 'name' => 'Admin', 'email' => 'admin@example.test', 'password' => 'x']);
        DB::table('users')->insert(['id' => 7, 'name' => 'Buyer', 'email' => 'buyer@example.test', 'password' => 'x']);
        DB::table('shop_countries')->insert(['id' => 1, 'name_en' => 'Kuwait', 'name_ar' => 'الكويت']);
        DB::table('shop_shipping_methods')->insert(['id' => 1, 'name_en' => 'Standard', 'name_ar' => 'عادي', 'cost' => 3.0]);
        DB::table('shop_products')->insert(['id' => 1, 'name_en' => 'Box', 'name_ar' => 'صندوق', 'image' => 'box.jpg', 'price' => 0.1, 'discount' => 0]);

        if ($includeLegacy) {
            DB::table('shop_orders')->insert([
                ['id' => 10, 'user_id' => 7, 'country_id' => 1, 'shipping_method_id' => 1, 'status' => 2, 'fname' => 'A', 'lname' => 'B', 'address_1' => 'X', 'city' => 'K', 'postcode' => '1', 'phone' => '1', 'email' => 'a@e.test'],
                ['id' => 11, 'user_id' => 7, 'country_id' => 1, 'shipping_method_id' => 1, 'status' => 3, 'fname' => 'A', 'lname' => 'B', 'address_1' => 'X', 'city' => 'K', 'postcode' => '1', 'phone' => '1', 'email' => 'a@e.test'],
                ['id' => 12, 'user_id' => 7, 'country_id' => 1, 'shipping_method_id' => 1, 'status' => 0, 'fname' => 'A', 'lname' => 'B', 'address_1' => 'X', 'city' => 'K', 'postcode' => '1', 'phone' => '1', 'email' => 'a@e.test'],
            ]);
        }

        (require database_path('migrations/2026_12_26_120000_add_order_lifecycle_and_reconciliation_columns_to_shop_orders.php'))->up();

        View::share('data', array_fill_keys([
            'logo_image', 'hotline', 'email', 'facebook', 'instagram', 'youtube', 'linkedin',
            'address', 'address2', 'copyright', 'whatsapp',
        ], 'fixture'));
        View::share('categories', collect([]));

        return [Admin::findOrFail(1), User::findOrFail(7)];
    }
}
