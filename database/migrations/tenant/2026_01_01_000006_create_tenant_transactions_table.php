<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
            $table->string('invoice_code')->unique();
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->string('customer_type')->default('umum'); // umum, mitra
            $table->timestamp('entry_date');
            $table->timestamp('deadline');
            $table->timestamp('completion_date')->nullable();
            $table->timestamp('pickup_date')->nullable();
            $table->timestamp('payment_date')->nullable();
            $table->string('payment_status')->default('Belum Dibayar'); // Belum Dibayar, Sudah Dibayar
            $table->string('status')->default('Baru'); // Baru, Proses, Selesai, Diambil, Dibatalkan
            $table->foreignId('payment_method_id')->nullable()->constrained('payment_methods')->nullOnDelete();
            $table->foreignId('cashier_id')->nullable()->constrained('users')->nullOnDelete();
            
            // Cancellation details
            $table->text('cancel_reason')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();

            // BILLING SNAPSHOT (Immutability contract)
            $table->decimal('subtotal_normal', 12, 2)->default(0);
            $table->decimal('discount_total', 12, 2)->default(0);
            $table->decimal('grand_total', 12, 2)->default(0);
            $table->string('benefit_type')->nullable(); // reward_member, promo_opening, promo_daily, promo_sepatu
            $table->text('benefit_description')->nullable();
            
            // Locked Promo & Reward Rules at Creation
            $table->string('locked_promo_type')->nullable();
            $table->decimal('locked_promo_min_qty', 8, 2)->default(0);
            $table->decimal('locked_promo_free_qty', 8, 2)->default(0);
            $table->string('locked_promo_unit')->nullable();
            $table->string('locked_promo_label')->nullable();
            $table->integer('locked_reward_points_used')->default(0);
            $table->decimal('locked_reward_free_qty', 8, 2)->default(0);
            $table->timestamp('snapshot_calculated_at')->nullable();

            $table->timestamps();

            $table->index(['branch_id', 'status', 'payment_status']);
            $table->index(['entry_date', 'deadline']);
        });

        Schema::create('transaction_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transaction_id')->constrained('transactions')->cascadeOnDelete();
            $table->foreignId('package_id')->constrained('packages')->cascadeOnDelete();
            $table->decimal('qty', 8, 2)->default(0);
            $table->decimal('price', 12, 2)->default(0);
            $table->decimal('subtotal', 12, 2)->default(0);
            $table->text('customer_notes')->nullable();
            $table->boolean('is_cancelled')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transaction_details');
        Schema::dropIfExists('transactions');
    }
};
