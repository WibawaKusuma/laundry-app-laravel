<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('member_point_ledger', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->foreignId('transaction_id')->nullable()->constrained()->nullOnDelete();
            $table->integer('points_delta');
            $table->unsignedTinyInteger('balance_after');
            $table->string('reason', 80)->index();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['customer_id', 'created_at'], 'member_points_customer_date_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('member_point_ledger');
    }
};
