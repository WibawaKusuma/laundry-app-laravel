<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('billing_snapshots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transaction_id')->unique()->constrained()->cascadeOnDelete();
            $table->unsignedInteger('subtotal_normal')->default(0);
            $table->unsignedInteger('discount_total')->default(0);
            $table->unsignedInteger('grand_total')->default(0);
            $table->string('benefit_type', 50)->nullable()->index();
            $table->text('benefit_description')->nullable();
            $table->json('rule_snapshot')->nullable();
            $table->dateTime('snapshotted_at')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('billing_snapshots');
    }
};
