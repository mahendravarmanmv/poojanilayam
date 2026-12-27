<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Additive only: which priests perform which pooja, ticked in the admin panel. */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('pooja_priests')) {
            return;
        }

        Schema::create('pooja_priests', function (Blueprint $table) {
            $table->foreignId('pooja_id')->constrained('poojas')->cascadeOnDelete();
            $table->foreignId('pujari_profile_id')->index()->constrained('pujari_profiles')->cascadeOnDelete();
            $table->primary(['pooja_id', 'pujari_profile_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pooja_priests');
    }
};
