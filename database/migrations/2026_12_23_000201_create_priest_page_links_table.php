<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Additive only: the short address of each priest's personal page
 * (poojago.com/karthiksharma), with earlier addresses kept so they redirect.
 * A deleted priest's rows stay with an empty priest, so an automatic address
 * never sends someone else's visitors to a new priest.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('priest_page_links')) {
            return;
        }

        Schema::create('priest_page_links', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pujari_profile_id')->nullable()->constrained('pujari_profiles')->nullOnDelete();
            $table->string('handle', 60)->unique();
            $table->boolean('is_current')->default(true);
            $table->timestamps();

            $table->index(['pujari_profile_id', 'is_current']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('priest_page_links');
    }
};
