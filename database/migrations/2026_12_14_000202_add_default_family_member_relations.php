<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The "Relation" list on My Family was empty because family_member_relations
 * had no rows. Adds the usual relations; existing rows (same slug or name) are
 * left untouched, so this is safe to run on a database that already has some.
 */
return new class extends Migration
{
    private const RELATIONS = [
        'Father', 'Mother', 'Spouse', 'Son', 'Daughter', 'Brother', 'Sister',
        'Grandfather', 'Grandmother', 'Grandson', 'Granddaughter',
        'Father-in-law', 'Mother-in-law', 'Son-in-law', 'Daughter-in-law',
        'Uncle', 'Aunt', 'Nephew', 'Niece', 'Cousin', 'Friend', 'Other',
    ];

    public function up(): void
    {
        if (! Schema::hasTable('family_member_relations')) {
            return;
        }

        $now = now();
        foreach (self::RELATIONS as $name) {
            $slug = \Illuminate\Support\Str::slug($name);
            $exists = DB::table('family_member_relations')
                ->where('slug', $slug)->orWhere('name', $name)->exists();

            if (! $exists) {
                DB::table('family_member_relations')->insert([
                    'name' => $name,
                    'slug' => $slug,
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        // Rows may be in use by family members: nothing is removed.
    }
};
