<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('booking_slot_locks', function (Blueprint $table) {
            $table->foreignId('booking_id')
                ->nullable()
                ->after('booking_slot_id')
                ->constrained('bookings')
                ->nullOnDelete();

            $table->index(['booking_id', 'released_at']);
        });
    }

    public function down(): void
    {
        Schema::table('booking_slot_locks', function (Blueprint $table) {
            $table->dropIndex(['booking_id', 'released_at']);
            $table->dropConstrainedForeignId('booking_id');
        });
    }
};