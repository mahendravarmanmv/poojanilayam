<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Customer self-cancellation of pooja, priest and astrology bookings.
 *
 * One row per cancelled booking, whatever its kind, with the refund the
 * cancellation policy gives and where that refund stands. Refunds are paid
 * by the admin team by hand (Cashfree dashboard), who then mark them processed.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('customer_booking_cancellations')) {
            return;
        }

        Schema::create('customer_booking_cancellations', function (Blueprint $table) {
            $table->id();
            $table->string('booking_type', 20);              // pooja | priest | astrology
            $table->unsignedBigInteger('booking_id');         // id in bookings / priest_bookings / astrology_bookings
            $table->string('booking_reference', 64);
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('previous_status', 40)->nullable();
            $table->string('reason', 500)->nullable();
            $table->timestamp('service_starts_at')->nullable();
            $table->decimal('hours_before', 8, 2)->nullable();
            $table->string('policy_rule', 60);                // e.g. in_person_72h, digital_24h, unpaid
            $table->unsignedTinyInteger('refund_percent')->default(0);
            $table->decimal('paid_amount', 12, 2)->default(0);
            $table->decimal('refund_amount', 12, 2)->default(0);
            $table->string('refund_status', 30)->default('not_applicable'); // not_applicable | pending | processed
            $table->string('refund_reference', 120)->nullable();
            $table->text('admin_remarks')->nullable();
            $table->foreignId('processed_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('refund_processed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();

            $table->unique(['booking_type', 'booking_id'], 'cbc_booking_unique');
            $table->index(['refund_status', 'cancelled_at'], 'cbc_refund_status_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_booking_cancellations');
    }
};
