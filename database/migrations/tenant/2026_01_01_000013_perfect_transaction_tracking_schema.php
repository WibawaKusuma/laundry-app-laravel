<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Transactions: Add remaining_balance, total_pieces, perfume_name, processing_branch_id
        Schema::table('transactions', function (Blueprint $table) {
            if (!Schema::hasColumn('transactions', 'remaining_balance')) {
                $table->decimal('remaining_balance', 12, 2)->default(0)->after('paid_amount');
            }
            if (!Schema::hasColumn('transactions', 'total_pieces')) {
                $table->integer('total_pieces')->default(0)->after('rack_location');
            }
            if (!Schema::hasColumn('transactions', 'perfume_name')) {
                $table->string('perfume_name', 50)->nullable()->after('total_pieces');
            }
            if (!Schema::hasColumn('transactions', 'processing_branch_id')) {
                $table->foreignId('processing_branch_id')->nullable()->after('branch_id')->constrained('branches')->nullOnDelete();
            }
        });

        // 2. Transaction Details: Add piece_count
        Schema::table('transaction_details', function (Blueprint $table) {
            if (!Schema::hasColumn('transaction_details', 'piece_count')) {
                $table->integer('piece_count')->default(0)->after('discount_amount');
            }
        });

        // 3. Transaction Payments: Full audit ledger for Cashier Shifts, Partial DP, and Final Settlements
        if (!Schema::hasTable('transaction_payments')) {
            Schema::create('transaction_payments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('transaction_id')->constrained('transactions')->cascadeOnDelete();
                $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
                $table->foreignId('cash_shift_id')->nullable()->constrained('cash_shifts')->nullOnDelete();
                $table->foreignId('cashier_id')->constrained('users')->cascadeOnDelete();
                $table->string('payment_type', 25)->default('lunas_awal'); // lunas_awal, dp, pelunasan
                $table->decimal('amount', 12, 2);
                $table->decimal('tendered', 12, 2);
                $table->decimal('change_due', 12, 2)->default(0);
                $table->foreignId('payment_method_id')->nullable()->constrained('payment_methods')->nullOnDelete();
                $table->string('reference_number', 100)->nullable();
                $table->text('notes')->nullable();
                $table->timestamp('paid_at')->useCurrent();
                $table->timestamps();

                $table->index(['transaction_id', 'paid_at']);
                $table->index(['branch_id', 'paid_at']);
                $table->index('cash_shift_id');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('transaction_payments');

        Schema::table('transaction_details', function (Blueprint $table) {
            $table->dropColumn('piece_count');
        });

        Schema::table('transactions', function (Blueprint $table) {
            $table->dropForeign(['processing_branch_id']);
            $table->dropColumn(['remaining_balance', 'total_pieces', 'perfume_name', 'processing_branch_id']);
        });
    }
};
