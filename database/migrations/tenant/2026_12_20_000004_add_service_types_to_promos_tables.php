<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('promos') && !Schema::hasColumn('promos', 'apply_to_all_service_types')) {
            Schema::table('promos', function (Blueprint $table) {
                $table->boolean('apply_to_all_service_types')->default(true)->after('apply_to_all_categories');
            });
        }

        if (!Schema::hasTable('promo_service_types')) {
            Schema::create('promo_service_types', function (Blueprint $table) {
                $table->id();
                $table->foreignId('promo_id')->constrained('promos')->cascadeOnDelete();
                $table->foreignId('service_type_id')->constrained('service_types')->cascadeOnDelete();
                $table->unique(['promo_id', 'service_type_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('promo_service_types');
        if (Schema::hasTable('promos') && Schema::hasColumn('promos', 'apply_to_all_service_types')) {
            Schema::table('promos', function (Blueprint $table) {
                $table->dropColumn('apply_to_all_service_types');
            });
        }
    }
};
