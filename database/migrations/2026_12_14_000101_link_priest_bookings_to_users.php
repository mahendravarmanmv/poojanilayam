<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Customer account pages: priest bookings are made on a public form, so they
 * had no link to the devotee's account. Adds priest_bookings.user_id (set when a
 * signed-in devotee books), backfills it from verified account emails, and
 * indexes the email columns the account pages fall back to for guest bookings
 * and guest donations.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('priest_bookings', 'user_id')) {
            Schema::table('priest_bookings', function (Blueprint $table) {
                $table->foreignId('user_id')->nullable()->after('booking_number')
                    ->constrained('users')->nullOnDelete();
                $table->index('email', 'priest_bookings_email_index');
            });
        }

        if (! $this->hasIndex('donations', 'donations_donor_email_index')) {
            Schema::table('donations', function (Blueprint $table) {
                $table->index('donor_email', 'donations_donor_email_index');
            });
        }

        // Existing bookings: link to the account with the same verified email.
        DB::table('priest_bookings')
            ->whereNull('user_id')
            ->whereNotNull('email')
            ->orderBy('id')
            ->each(function ($booking) {
                $userId = DB::table('users')
                    ->whereRaw('LOWER(email) = ?', [mb_strtolower(trim($booking->email))])
                    ->whereNotNull('email_verified_at')
                    ->whereNull('deleted_at')
                    ->value('id');

                if ($userId) {
                    DB::table('priest_bookings')->where('id', $booking->id)->update(['user_id' => $userId]);
                }
            });
    }

    public function down(): void
    {
        if ($this->hasIndex('donations', 'donations_donor_email_index')) {
            Schema::table('donations', function (Blueprint $table) {
                $table->dropIndex('donations_donor_email_index');
            });
        }

        if (Schema::hasColumn('priest_bookings', 'user_id')) {
            Schema::table('priest_bookings', function (Blueprint $table) {
                $table->dropConstrainedForeignId('user_id');
                $table->dropIndex('priest_bookings_email_index');
            });
        }
    }

    private function hasIndex(string $table, string $name): bool
    {
        return collect(Schema::getIndexes($table))->contains(fn ($index) => $index['name'] === $name);
    }
};
