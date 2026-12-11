<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Additive only: one horoscope per zodiac sign per date, written in the admin panel.
 * Only "published" rows are shown on the website.
 * Astrology page texts (hero, call to action) live in system_settings, group "astrology".
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('daily_horoscopes')) {
            return;
        }

        Schema::create('daily_horoscopes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('zodiac_sign_id')->constrained('zodiac_signs')->cascadeOnDelete();
            $table->date('horoscope_date');
            $table->decimal('rating', 2, 1)->nullable()->comment('0 to 5, half steps');
            $table->string('summary', 300)->comment('Short line shown on the sign card');
            $table->text('overview')->nullable();
            $table->text('love')->nullable();
            $table->text('career')->nullable();
            $table->text('finance')->nullable();
            $table->text('health')->nullable();
            $table->text('family')->nullable();
            $table->string('lucky_number', 30)->nullable();
            $table->string('lucky_color', 60)->nullable();
            $table->string('lucky_time', 60)->nullable();
            $table->enum('status', ['published', 'draft'])->default('published');
            $table->timestamps();

            $table->unique(['zodiac_sign_id', 'horoscope_date']);
            $table->index(['horoscope_date', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('daily_horoscopes');
    }
};
