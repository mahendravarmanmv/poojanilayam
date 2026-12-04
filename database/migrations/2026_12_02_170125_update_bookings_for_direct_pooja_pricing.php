<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            // Keep the legacy Temple reference, but make it optional.
            $table->dropForeign(['temple_pooja_id']);
            $table->unsignedBigInteger('temple_pooja_id')
                ->nullable()
                ->change();

            $table->foreign('temple_pooja_id')
                ->references('id')
                ->on('temple_poojas')
                ->restrictOnDelete();

            // Link new bookings directly to the Pooja.
            $table->foreignId('pooja_id')
                ->nullable()
                ->after('temple_pooja_id')
                ->constrained('poojas')
                ->restrictOnDelete();

            // Store the selected package reference and its snapshot.
            // No FK on pooja_pricing_id because admin updates recreate tiers.
            $table->unsignedBigInteger('pooja_pricing_id')
                ->nullable()
                ->after('pooja_id');

            $table->string('package_name', 255)->nullable();
            $table->string('package_description', 500)->nullable();
            $table->boolean('package_includes_samagri')
                ->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropForeign(['pooja_id']);
            $table->dropForeign(['temple_pooja_id']);

            $table->dropColumn([
                'pooja_id',
                'pooja_pricing_id',
                'package_name',
                'package_description',
                'package_includes_samagri',
            ]);

            $table->unsignedBigInteger('temple_pooja_id')
                ->nullable(false)
                ->change();

            $table->foreign('temple_pooja_id')
                ->references('id')
                ->on('temple_poojas')
                ->restrictOnDelete();
        });
    }
};
