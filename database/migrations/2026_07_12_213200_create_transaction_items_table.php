<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transaction_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('legacy_id')->nullable()->unique();
            $table->foreignId('transaction_id')->constrained()->cascadeOnDelete();
            $table->foreignId('laundry_package_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('package_name');
            $table->string('service_category_name')->nullable();
            $table->string('service_type_name')->nullable();
            $table->string('unit_name', 50)->nullable();
            $table->string('unit_code', 30)->nullable();
            $table->decimal('qty', 10, 3);
            $table->unsignedInteger('unit_price');
            $table->unsignedInteger('subtotal');
            $table->json('metadata')->nullable();
            $table->text('customer_notes')->nullable();
            $table->boolean('is_cancelled')->default(false)->index();
            $table->dateTime('cancelled_at')->nullable()->index();
            $table->string('cancel_reason')->nullable();
            $table->timestamps();

            $table->index(['transaction_id', 'is_cancelled'], 'trx_items_active_idx');
            $table->index(['laundry_package_id', 'is_cancelled'], 'trx_items_package_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transaction_items');
    }
};
