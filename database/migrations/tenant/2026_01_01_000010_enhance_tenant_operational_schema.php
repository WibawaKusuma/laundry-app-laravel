<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Customer: Add branch_id to comply with branch scoping SOP in AGENTS.md
        Schema::table('customers', function (Blueprint $table) {
            if (!Schema::hasColumn('customers', 'branch_id')) {
                $table->foreignId('branch_id')->nullable()->after('id')->constrained('branches')->nullOnDelete();
            }
        });

        // 2. Transactions: Add rack_location, paid_amount, change_amount
        Schema::table('transactions', function (Blueprint $table) {
            if (!Schema::hasColumn('transactions', 'rack_location')) {
                $table->string('rack_location')->nullable()->after('status');
            }
            if (!Schema::hasColumn('transactions', 'paid_amount')) {
                $table->decimal('paid_amount', 12, 2)->default(0)->after('grand_total');
            }
            if (!Schema::hasColumn('transactions', 'change_amount')) {
                $table->decimal('change_amount', 12, 2)->default(0)->after('paid_amount');
            }
        });

        // 3. Transaction Details: Add normalized promotional & actual qty columns
        Schema::table('transaction_details', function (Blueprint $table) {
            if (!Schema::hasColumn('transaction_details', 'qty_actual')) {
                $table->decimal('qty_actual', 8, 2)->nullable()->after('package_id');
            }
            if (!Schema::hasColumn('transaction_details', 'qty_free')) {
                $table->decimal('qty_free', 8, 2)->default(0)->after('qty_actual');
            }
            if (!Schema::hasColumn('transaction_details', 'qty_charged')) {
                $table->decimal('qty_charged', 8, 2)->nullable()->after('qty_free');
            }
            if (!Schema::hasColumn('transaction_details', 'discount_amount')) {
                $table->decimal('discount_amount', 12, 2)->default(0)->after('price');
            }
        });

        // 4. Order Status Logs: Tracking operator accountability & status timeline
        if (!Schema::hasTable('order_status_logs')) {
            Schema::create('order_status_logs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('transaction_id')->constrained('transactions')->cascadeOnDelete();
                $table->string('from_status')->nullable();
                $table->string('to_status');
                $table->string('rack_location')->nullable();
                $table->text('notes')->nullable();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('created_at')->useCurrent();

                $table->index(['transaction_id', 'created_at']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('order_status_logs');

        Schema::table('transaction_details', function (Blueprint $table) {
            $table->dropColumn(['qty_actual', 'qty_free', 'qty_charged', 'discount_amount']);
        });

        Schema::table('transactions', function (Blueprint $table) {
            $table->dropColumn(['rack_location', 'paid_amount', 'change_amount']);
        });

        Schema::table('customers', function (Blueprint $table) {
            $table->dropForeign(['branch_id']);
            $table->dropColumn('branch_id');
        });
    }
};
