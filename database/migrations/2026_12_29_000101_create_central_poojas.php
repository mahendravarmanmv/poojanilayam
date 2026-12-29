<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One central pooja list. A priest's service points to a pooja in it and has its own price packages.
 * Priests can ask for a missing pooja: it is saved with status "pending" until the team approves it.
 * The same changes for the live database are in deploy/central-poojas.sql.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('poojas', function (Blueprint $table) {
            $table->foreignId('requested_by_pujari_id')->nullable()->constrained('pujari_profiles')->nullOnDelete();
            $table->string('review_note', 500)->nullable();
            $table->index(['status', 'is_active']);
        });

        Schema::table('pujari_services', function (Blueprint $table) {
            $table->foreignId('pooja_id')->nullable()->after('pujari_profile_id')->constrained('poojas')->nullOnDelete();
        });

        Schema::create('pujari_service_packages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pujari_service_id')->constrained('pujari_services')->cascadeOnDelete();
            $table->string('type', 20);
            $table->string('title', 60);
            $table->decimal('price', 10, 2);
            $table->decimal('discount_price', 10, 2)->nullable();
            $table->string('description', 500)->nullable();
            $table->boolean('includes_samagri')->default(false);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
            $table->unique(['pujari_service_id', 'title']);
        });

        Schema::table('priest_bookings', function (Blueprint $table) {
            $table->foreignId('pujari_service_package_id')->nullable()->after('pujari_service_id')->constrained('pujari_service_packages')->nullOnDelete();
            $table->string('sankalpam', 500)->nullable()->after('pincode'); // names, gotram, nakshatram as the devotee wrote them
        });
    }

    public function down(): void
    {
        Schema::table('priest_bookings', function (Blueprint $table) {
            $table->dropConstrainedForeignId('pujari_service_package_id');
            $table->dropColumn('sankalpam');
        });
        Schema::dropIfExists('pujari_service_packages');
        Schema::table('pujari_services', fn (Blueprint $table) => $table->dropConstrainedForeignId('pooja_id'));
        Schema::table('poojas', function (Blueprint $table) {
            $table->dropIndex(['status', 'is_active']);
            $table->dropConstrainedForeignId('requested_by_pujari_id');
            $table->dropColumn('review_note');
        });
    }
};
