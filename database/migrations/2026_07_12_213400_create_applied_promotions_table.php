<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('applied_promotions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transaction_id')->constrained()->cascadeOnDelete();
            $table->foreignId('promotion_rule_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 50)->index();
            $table->string('label');
            $table->decimal('eligible_qty', 10, 3)->default(0);
            $table->decimal('free_qty', 10, 3)->default(0);
            $table->string('unit_code', 30)->nullable();
            $table->unsignedInteger('discount_amount')->default(0);
            $table->json('rule_snapshot')->nullable();
            $table->json('calculation_detail')->nullable();
            $table->timestamps();

            $table->index(['transaction_id', 'type'], 'applied_promo_trx_type_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('applied_promotions');
    }
};
