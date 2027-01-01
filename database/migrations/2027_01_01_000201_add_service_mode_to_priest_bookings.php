<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * How a priest booking is performed, saved when it is made ("online" for now), so its refund rule never
 * changes later. Empty: booked before this column, under the home-visit rule.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('priest_bookings', 'service_mode')) {
            Schema::table('priest_bookings', function (Blueprint $table) {
                $table->string('service_mode', 30)->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('priest_bookings', 'service_mode')) {
            Schema::table('priest_bookings', function (Blueprint $table) {
                $table->dropColumn('service_mode');
            });
        }
    }
};
