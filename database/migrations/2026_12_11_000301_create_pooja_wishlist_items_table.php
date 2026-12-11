<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Additive only: poojas a customer saved with the heart on the /poojas page.
 * Kept apart from the Store wishlist (wishlist_items) and priest_wishlist_items.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('pooja_wishlist_items')) {
            return;
        }

        Schema::create('pooja_wishlist_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('pooja_id')->constrained('poojas')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['user_id', 'pooja_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pooja_wishlist_items');
    }
};
