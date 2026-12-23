<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Some databases already got these columns by hand, so only the missing ones are added.
        $missing = array_flip(array_diff(
            ['devotee_name', 'devotee_phone', 'devotee_email', 'devotee_dob'],
            Schema::getColumnListing('bookings'),
        ));

        if ($missing === []) {
            return;
        }

        Schema::table('bookings', function (Blueprint $table) use ($missing) {
            if (isset($missing['devotee_name'])) {
                $table->string('devotee_name', 200)->nullable()->after('booking_date');
            }
            if (isset($missing['devotee_phone'])) {
                $table->string('devotee_phone', 30)->nullable()->after('devotee_name');
            }
            if (isset($missing['devotee_email'])) {
                $table->string('devotee_email', 255)->nullable()->after('devotee_phone');
            }
            if (isset($missing['devotee_dob'])) {
                $table->date('devotee_dob')->nullable()->after('devotee_email');
            }
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn([
                'devotee_name',
                'devotee_phone',
                'devotee_email',
                'devotee_dob',
            ]);
        });
    }
};
