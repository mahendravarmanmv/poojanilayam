<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Additive only: the Google account that makes the Meet links (connected in the admin), and one
 * link per paid pooja or priest booking. Same tables as deploy/google-meet.sql.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('google_meet_connections')) {
            Schema::create('google_meet_connections', function (Blueprint $table) {
                $table->id();
                $table->string('account_email', 191);
                $table->text('refresh_token'); // encrypted, see App\Services\Meetings\GoogleMeet
                $table->unsignedBigInteger('connected_by')->nullable();
                $table->timestamp('connected_at')->nullable();
                $table->string('last_error', 100)->nullable();
                $table->timestamp('last_error_at')->nullable();
                $table->timestamp('alerted_at')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('booking_meetings')) {
            Schema::create('booking_meetings', function (Blueprint $table) {
                $table->id();
                $table->string('booking_type', 20); // pooja | priest
                $table->unsignedBigInteger('booking_id');
                $table->unsignedBigInteger('pujari_profile_id')->nullable(); // the priest this link is for
                $table->string('space_name', 191)->nullable();
                $table->string('meeting_uri', 191)->nullable();
                $table->string('status', 20)->default('pending'); // pending | ready | cancelled
                $table->unsignedSmallInteger('attempts')->default(0);
                $table->timestamp('next_attempt_at')->nullable();
                $table->char('claim_token', 32)->nullable(); // set while one request is asking Google
                $table->string('last_error', 100)->nullable();
                $table->timestamp('customer_emailed_at')->nullable();
                $table->timestamp('priest_emailed_at')->nullable();
                $table->timestamp('alerted_at')->nullable();
                $table->timestamps();
                $table->unique(['booking_type', 'booking_id']);
                $table->index(['status', 'next_attempt_at']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_meetings');
        Schema::dropIfExists('google_meet_connections');
    }
};
