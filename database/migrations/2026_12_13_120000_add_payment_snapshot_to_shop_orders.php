<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('shop_orders', function (Blueprint $table) {
            $table->decimal('payment_shipping', 12, 3)->nullable();
            $table->decimal('payment_amount', 15, 3)->nullable();
            $table->char('payment_currency', 3)->nullable();
            $table->string('mf_invoice_id', 64)->nullable()->unique();
            $table->text('mf_invoice_url')->nullable();
            $table->timestamp('mf_invoice_started_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('shop_orders', function (Blueprint $table) {
            $table->dropUnique(['mf_invoice_id']);
            $table->dropColumn([
                'payment_shipping', 'payment_amount', 'payment_currency',
                'mf_invoice_id', 'mf_invoice_url', 'mf_invoice_started_at',
            ]);
        });
    }
};
