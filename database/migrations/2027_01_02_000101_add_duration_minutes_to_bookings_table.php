<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A pooja has no time of its own any more: its priests set it. Each booking now keeps the time it was
 * made with. Earlier bookings get the time their pooja had. Same change as deploy/pooja-times.sql.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('bookings', 'duration_minutes')) {
            return;
        }

        Schema::table('bookings', fn (Blueprint $table) => $table->unsignedSmallInteger('duration_minutes')->nullable()->after('end_time'));

        DB::update('UPDATE bookings b LEFT JOIN temple_poojas t ON t.id = b.temple_pooja_id JOIN poojas p ON p.id = COALESCE(b.pooja_id, t.pooja_id) SET b.duration_minutes = p.duration_minutes, b.updated_at = b.updated_at');
    }

    public function down(): void
    {
        Schema::table('bookings', fn (Blueprint $table) => $table->dropColumn('duration_minutes'));
    }
};
