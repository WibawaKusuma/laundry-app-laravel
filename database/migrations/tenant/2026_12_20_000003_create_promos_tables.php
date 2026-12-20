<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('promos')) {
            Schema::create('promos', function (Blueprint $table) {
                $table->id();
                $table->string('name', 120);
                $table->string('description', 255)->nullable();
                $table->string('discount_type', 20); // percentage | fixed
                $table->decimal('discount_value', 14, 2);
                $table->decimal('max_discount_amount', 14, 2)->nullable();
                $table->decimal('min_order_amount', 14, 2)->default(0);
                $table->boolean('apply_to_all_branches')->default(true);
                $table->boolean('apply_to_all_categories')->default(true);
                $table->timestamp('start_at');
                $table->timestamp('end_at');
                $table->boolean('is_active')->default(true);
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('promo_categories')) {
            Schema::create('promo_categories', function (Blueprint $table) {
                $table->id();
                $table->foreignId('promo_id')->constrained('promos')->cascadeOnDelete();
                $table->foreignId('category_id')->constrained('categories')->cascadeOnDelete();
                $table->unique(['promo_id', 'category_id']);
            });
        }

        if (!Schema::hasTable('promo_branches')) {
            Schema::create('promo_branches', function (Blueprint $table) {
                $table->id();
                $table->foreignId('promo_id')->constrained('promos')->cascadeOnDelete();
                $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
                $table->unique(['promo_id', 'branch_id']);
            });
        }

        if (Schema::hasTable('transactions') && !Schema::hasColumn('transactions', 'promo_id')) {
            Schema::table('transactions', function (Blueprint $table) {
                $table->foreignId('promo_id')->nullable()->constrained('promos')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('transactions') && Schema::hasColumn('transactions', 'promo_id')) {
            Schema::table('transactions', function (Blueprint $table) {
                $table->dropConstrainedForeignId('promo_id');
            });
        }
        Schema::dropIfExists('promo_branches');
        Schema::dropIfExists('promo_categories');
        Schema::dropIfExists('promos');
    }
};
