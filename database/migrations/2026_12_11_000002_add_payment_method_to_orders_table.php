<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Additive only: record how a Store order is paid (cod / cashfree) and when an
 * unpaid online order stops holding stock.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            if (! Schema::hasColumn('orders', 'payment_method')) {
                $table->string('payment_method', 30)->nullable()->after('payment_reference');
            }
            if (! Schema::hasColumn('orders', 'payment_due_at')) {
                $table->dateTime('payment_due_at')->nullable()->after('payment_method');
            }
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->index(['payment_method', 'payment_status'], 'orders_payment_method_status_index');
            $table->index(['status', 'payment_due_at'], 'orders_status_payment_due_index');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex('orders_payment_method_status_index');
            $table->dropIndex('orders_status_payment_due_index');
            $table->dropColumn(['payment_method', 'payment_due_at']);
        });
    }
};
