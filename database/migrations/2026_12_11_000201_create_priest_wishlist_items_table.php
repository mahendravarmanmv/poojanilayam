<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Additive only: priests a customer saved with the heart on the /priests page.
 * Kept apart from the Store wishlist (wishlist_items holds products only).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('priest_wishlist_items')) {
            return;
        }

        Schema::create('priest_wishlist_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('pujari_profile_id')->constrained('pujari_profiles')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['user_id', 'pujari_profile_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('priest_wishlist_items');
    }
};
