<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('promotion_rules', function (Blueprint $table) {
            $table->id();
            $table->string('type', 50)->index();
            $table->string('name');
            $table->string('label');
            $table->boolean('is_active')->default(false)->index();
            $table->unsignedSmallInteger('priority')->default(100)->index();
            $table->decimal('min_qty', 10, 3)->default(0);
            $table->decimal('free_qty', 10, 3)->default(0);
            $table->string('unit_code', 30)->nullable()->index();
            $table->json('conditions')->nullable();
            $table->dateTime('starts_at')->nullable()->index();
            $table->dateTime('ends_at')->nullable()->index();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['type', 'is_active', 'priority'], 'promo_lookup_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('promotion_rules');
    }
};
