<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Additive only: the 12 rashis shown on the Astrology page.
 * The rows are inserted here (not in a seeder) so the live site gets them with the table.
 * Admins can edit names, descriptions and order; slugs stay fixed.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('zodiac_signs')) {
            Schema::create('zodiac_signs', function (Blueprint $table) {
                $table->id();
                $table->string('slug', 50)->unique()->comment('English sign in lowercase, e.g. aries');
                $table->string('name', 100)->comment('Vedic name, e.g. Mesha');
                $table->string('english_name', 100);
                $table->string('symbol', 16);
                $table->string('date_range', 60)->nullable();
                $table->string('element', 30)->nullable();
                $table->string('ruling_planet', 60)->nullable();
                $table->text('description')->nullable();
                $table->enum('status', ['active', 'inactive'])->default('active');
                $table->unsignedSmallInteger('sort_order')->default(0);
                $table->timestamps();

                $table->index(['status', 'sort_order']);
            });
        }

        if (DB::table('zodiac_signs')->exists()) {
            return;
        }

        $now = now();
        $signs = [
            ['aries', 'Mesha', 'Aries', '♈', 'Mar 21 – Apr 19', 'Fire', 'Mars (Mangal)'],
            ['taurus', 'Vrishabha', 'Taurus', '♉', 'Apr 20 – May 20', 'Earth', 'Venus (Shukra)'],
            ['gemini', 'Mithuna', 'Gemini', '♊', 'May 21 – Jun 20', 'Air', 'Mercury (Budha)'],
            ['cancer', 'Karkataka', 'Cancer', '♋', 'Jun 21 – Jul 22', 'Water', 'Moon (Chandra)'],
            ['leo', 'Simha', 'Leo', '♌', 'Jul 23 – Aug 22', 'Fire', 'Sun (Surya)'],
            ['virgo', 'Kanya', 'Virgo', '♍', 'Aug 23 – Sep 22', 'Earth', 'Mercury (Budha)'],
            ['libra', 'Tula', 'Libra', '♎', 'Sep 23 – Oct 22', 'Air', 'Venus (Shukra)'],
            ['scorpio', 'Vrishchika', 'Scorpio', '♏', 'Oct 23 – Nov 21', 'Water', 'Mars (Mangal)'],
            ['sagittarius', 'Dhanu', 'Sagittarius', '♐', 'Nov 22 – Dec 21', 'Fire', 'Jupiter (Guru)'],
            ['capricorn', 'Makara', 'Capricorn', '♑', 'Dec 22 – Jan 19', 'Earth', 'Saturn (Shani)'],
            ['aquarius', 'Kumbha', 'Aquarius', '♒', 'Jan 20 – Feb 18', 'Air', 'Saturn (Shani)'],
            ['pisces', 'Meena', 'Pisces', '♓', 'Feb 19 – Mar 20', 'Water', 'Jupiter (Guru)'],
        ];

        DB::table('zodiac_signs')->insert(collect($signs)->map(fn (array $sign, int $i) => [
            'slug' => $sign[0],
            'name' => $sign[1],
            'english_name' => $sign[2],
            'symbol' => $sign[3],
            'date_range' => $sign[4],
            'element' => $sign[5],
            'ruling_planet' => $sign[6],
            'description' => null,
            'status' => 'active',
            'sort_order' => $i + 1,
            'created_at' => $now,
            'updated_at' => $now,
        ])->all());
    }

    public function down(): void
    {
        Schema::dropIfExists('zodiac_signs');
    }
};
