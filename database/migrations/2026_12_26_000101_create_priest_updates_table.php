<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Additive only: one row per priest with the private link they got to add or correct
 * details, and what they sent until the team accepts it in the admin.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('priest_updates')) {
            return;
        }

        Schema::create('priest_updates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pujari_profile_id')->unique()->constrained('pujari_profiles')->cascadeOnDelete();
            $table->char('token_hash', 64)->nullable()->unique();
            $table->timestamp('expires_at')->nullable();
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->timestamp('opened_at')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->longText('details')->nullable();
            $table->timestamp('submitted_at')->nullable()->index();
            $table->timestamp('reviewed_at')->nullable();
            $table->unsignedBigInteger('reviewed_by')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('priest_updates');
    }
};
