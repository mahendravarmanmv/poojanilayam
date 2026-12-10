<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Additive only: delivery serviceability for the Store.
 * Store-wide settings (shipping fee, payment options) live in system_settings, group "store".
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('store_serviceable_pincodes')) {
            return;
        }

        Schema::create('store_serviceable_pincodes', function (Blueprint $table) {
            $table->id();
            $table->string('pincode', 6)->unique();
            $table->string('city', 150)->nullable();
            $table->string('state', 150)->nullable();
            $table->boolean('cod_available')->default(true);
            $table->decimal('shipping_fee', 10, 2)->nullable()->comment('Overrides the store flat fee when set');
            $table->unsignedSmallInteger('delivery_days_min')->nullable();
            $table->unsignedSmallInteger('delivery_days_max')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['is_active', 'pincode']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('store_serviceable_pincodes');
    }
};
