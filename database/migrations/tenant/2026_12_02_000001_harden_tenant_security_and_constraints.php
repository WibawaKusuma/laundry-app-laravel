<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Harden tenant database integrity, concurrency safety, and query performance:
     * 1. Explicit is_cash flag on payment_methods (replaces fragile string matching).
     * 2. Idempotency keys on transactions & transaction_payments (prevents double-submit).
     * 3. PostgreSQL CHECK constraints for financial invariants.
     * 4. Partial unique index on cash_shifts (one open shift per user per branch).
     * 5. Composite indexes for order tracking & reporting.
     */
    public function up(): void
    {
        // 1. Explicit is_cash column on payment_methods
        if (!Schema::hasColumn('payment_methods', 'is_cash')) {
            Schema::table('payment_methods', function (Blueprint $table) {
                $table->boolean('is_cash')->default(false)->after('name');
            });

            DB::table('payment_methods')
                ->whereRaw("LOWER(TRIM(name)) IN ('cash', 'tunai')")
                ->update(['is_cash' => true]);
        }

        // 2. Idempotency keys for POS checkout & payment settlement
        if (!Schema::hasColumn('transactions', 'idempotency_key')) {
            Schema::table('transactions', function (Blueprint $table) {
                $table->string('idempotency_key', 64)->nullable()->unique()->after('invoice_code');
            });
        }

        if (!Schema::hasColumn('transaction_payments', 'idempotency_key')) {
            Schema::table('transaction_payments', function (Blueprint $table) {
                $table->string('idempotency_key', 64)->nullable()->unique()->after('transaction_id');
            });
        }

        // 3. PostgreSQL financial CHECK constraints
        $this->ensureCheckConstraint(
            'transactions',
            'chk_transactions_amounts_non_negative',
            'subtotal_normal >= 0 AND discount_total >= 0 AND grand_total >= 0 AND paid_amount >= 0 AND remaining_balance >= 0 AND change_amount >= 0'
        );
        $this->ensureCheckConstraint(
            'transaction_payments',
            'chk_transaction_payments_amount_positive',
            'amount > 0'
        );
        $this->ensureCheckConstraint(
            'expenses',
            'chk_expenses_amount_positive',
            'amount > 0'
        );

        // 4. Prevent concurrent double-open shifts per user per branch
        DB::statement("CREATE UNIQUE INDEX IF NOT EXISTS cash_shifts_one_open_per_branch_user ON cash_shifts (branch_id, user_id) WHERE status = 'open'");

        // 5. Composite indexes for order tracking & reporting
        DB::statement('CREATE INDEX IF NOT EXISTS transactions_branch_status_entry_idx ON transactions (branch_id, status, entry_date DESC)');
        DB::statement('CREATE INDEX IF NOT EXISTS transactions_branch_payment_status_idx ON transactions (branch_id, payment_status)');
        DB::statement('CREATE INDEX IF NOT EXISTS order_status_logs_trx_created_idx ON order_status_logs (transaction_id, created_at)');
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS order_status_logs_trx_created_idx');
        DB::statement('DROP INDEX IF EXISTS transactions_branch_payment_status_idx');
        DB::statement('DROP INDEX IF EXISTS transactions_branch_status_entry_idx');
        DB::statement('DROP INDEX IF EXISTS cash_shifts_one_open_per_branch_user');

        DB::statement('ALTER TABLE expenses DROP CONSTRAINT IF EXISTS chk_expenses_amount_positive');
        DB::statement('ALTER TABLE transaction_payments DROP CONSTRAINT IF EXISTS chk_transaction_payments_amount_positive');
        DB::statement('ALTER TABLE transactions DROP CONSTRAINT IF EXISTS chk_transactions_amounts_non_negative');

        if (Schema::hasColumn('transaction_payments', 'idempotency_key')) {
            Schema::table('transaction_payments', function (Blueprint $table) {
                $table->dropUnique(['idempotency_key']);
                $table->dropColumn('idempotency_key');
            });
        }

        if (Schema::hasColumn('transactions', 'idempotency_key')) {
            Schema::table('transactions', function (Blueprint $table) {
                $table->dropUnique(['idempotency_key']);
                $table->dropColumn('idempotency_key');
            });
        }

        if (Schema::hasColumn('payment_methods', 'is_cash')) {
            Schema::table('payment_methods', function (Blueprint $table) {
                $table->dropColumn('is_cash');
            });
        }
    }

    private function ensureCheckConstraint(string $table, string $constraintName, string $expression): void
    {
        $exists = DB::selectOne(
            'SELECT 1 FROM pg_constraint WHERE conname = ?',
            [$constraintName]
        );

        if (!$exists) {
            DB::statement("ALTER TABLE {$table} ADD CONSTRAINT {$constraintName} CHECK ({$expression})");
        }
    }
};
