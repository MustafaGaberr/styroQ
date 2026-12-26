<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('shop_orders', function (Blueprint $table) {
            if (! Schema::hasColumn('shop_orders', 'fulfillment_status')) {
                $table->string('fulfillment_status', 32)->default('open');
            }
            if (! Schema::hasColumn('shop_orders', 'archived_at')) {
                $table->timestamp('archived_at')->nullable();
            }
            if (! Schema::hasColumn('shop_orders', 'mf_last_status')) {
                $table->string('mf_last_status', 32)->nullable();
            }
            if (! Schema::hasColumn('shop_orders', 'mf_verified_at')) {
                $table->timestamp('mf_verified_at')->nullable();
            }
            if (! Schema::hasColumn('shop_orders', 'mf_invoice_expires_at')) {
                $table->timestamp('mf_invoice_expires_at')->nullable();
            }
        });

        Schema::table('shop_orders', function (Blueprint $table) {
            $table->index(['status', 'fulfillment_status', 'archived_at'], 'shop_orders_lifecycle_idx');
            $table->index(['status', 'mf_invoice_id', 'mf_verified_at'], 'shop_orders_reconcile_idx');
        });

        // Non-destructive legacy backfill: preserve historical `status` untouched
        // and never invent payment information for legacy Delivered/Cancelled orders.
        DB::table('shop_orders')
            ->where('status', 2)
            ->where('fulfillment_status', 'open')
            ->update(['fulfillment_status' => 'delivered']);

        DB::table('shop_orders')
            ->where('status', 3)
            ->where('fulfillment_status', 'open')
            ->update(['fulfillment_status' => 'cancelled']);
    }

    public function down(): void
    {
        Schema::table('shop_orders', function (Blueprint $table) {
            $table->dropIndex('shop_orders_lifecycle_idx');
            $table->dropIndex('shop_orders_reconcile_idx');
            $table->dropColumn([
                'fulfillment_status',
                'archived_at',
                'mf_last_status',
                'mf_verified_at',
                'mf_invoice_expires_at',
            ]);
        });
    }
};
