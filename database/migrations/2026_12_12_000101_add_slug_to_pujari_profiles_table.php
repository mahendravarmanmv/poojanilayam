<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Clean, unique web addresses for priest profiles (/priests/sri-narasimha-shastry
 * instead of /priests/Sri%20Narasimha%20Shastry).
 *
 * Adds a unique, indexed `slug` column and fills it for every existing priest,
 * soft-deleted ones included, so old links can be redirected. New priests get a
 * slug from the PujariProfile model (website and admin) when they are saved.
 * The column stays nullable so no existing insert path can fail on it.
 */
return new class extends Migration
{
    /** Words already used by other /priests/... routes. */
    private const RESERVED = ['wishlist', 'booking'];

    public function up(): void
    {
        if (! Schema::hasColumn('pujari_profiles', 'slug')) {
            Schema::table('pujari_profiles', function (Blueprint $table) {
                $table->string('slug', 170)->nullable()->unique()->after('display_name');
            });
        }

        $taken = DB::table('pujari_profiles')->whereNotNull('slug')->pluck('slug')
            ->map(fn ($slug) => mb_strtolower($slug))->flip()->all();

        DB::table('pujari_profiles')
            ->whereNull('slug')
            ->orderBy('id')
            ->select(['id', 'display_name', 'pujari_number'])
            ->chunkById(200, function ($rows) use (&$taken) {
                foreach ($rows as $row) {
                    $base = Str::limit(Str::slug((string) $row->display_name), 150, '')
                        ?: Str::slug((string) $row->pujari_number)
                        ?: 'priest-' . $row->id;
                    $base = trim($base, '-');

                    $slug = $base;
                    for ($i = 2; isset($taken[$slug]) || in_array($slug, self::RESERVED, true); $i++) {
                        $slug = $base . '-' . $i;
                    }

                    $taken[$slug] = true;
                    DB::table('pujari_profiles')->where('id', $row->id)->update(['slug' => $slug]);
                }
            });
    }

    public function down(): void
    {
        if (Schema::hasColumn('pujari_profiles', 'slug')) {
            Schema::table('pujari_profiles', function (Blueprint $table) {
                $table->dropUnique(['slug']);
                $table->dropColumn('slug');
            });
        }
    }
};
