<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Phase 1 Ledger & Reporting Perfection:
     * 1. PostgreSQL CHECK constraints for transaction status & payment_status.
     * 2. category_name_snapshot on transaction_details (+ safe backfill).
     * 3. payment_method_name_snapshot & voided_by on transaction_payments (+ safe backfill).
     * 4. total_cash_in & total_cash_out snapshots on cash_shifts.
     * 5. Soft-void audit columns on expenses (is_void, voided_at, voided_by, void_reason).
     * 6. ON DELETE RESTRICT on order_status_logs.user_id.
     */
    public function up(): void
    {
        // 1. Transaction status & payment_status CHECK constraints
        $this->ensureCheckConstraint(
            'transactions',
            'chk_transactions_status_valid',
            "status IN ('antrian', 'cuci', 'kering', 'setrika', 'siap_ambil', 'selesai', 'batal')"
        );
        $this->ensureCheckConstraint(
            'transactions',
            'chk_transactions_payment_status_valid',
            "payment_status IN ('belum_lunas', 'dp', 'lunas')"
        );

        // 2. category_name_snapshot on transaction_details
        if (!Schema::hasColumn('transaction_details', 'category_name_snapshot')) {
            Schema::table('transaction_details', function (Blueprint $table) {
                $table->string('category_name_snapshot', 100)->nullable()->after('package_name_snapshot');
            });

            DB::statement("
                UPDATE transaction_details td
                SET category_name_snapshot = COALESCE(c.name, 'Lainnya')
                FROM packages p
                LEFT JOIN categories c ON p.category_id = c.id
                WHERE td.package_id = p.id
                  AND td.category_name_snapshot IS NULL
            ");
        }

        // 3. payment_method_name_snapshot & voided_by on transaction_payments
        Schema::table('transaction_payments', function (Blueprint $table) {
            if (!Schema::hasColumn('transaction_payments', 'payment_method_name_snapshot')) {
                $table->string('payment_method_name_snapshot', 100)->nullable()->after('payment_method_id');
            }
            if (!Schema::hasColumn('transaction_payments', 'voided_by')) {
                $table->foreignId('voided_by')->nullable()->after('voided_at')->constrained('users')->restrictOnDelete();
            }
        });

        DB::statement("
            UPDATE transaction_payments tp
            SET payment_method_name_snapshot = pm.name
            FROM payment_methods pm
            WHERE tp.payment_method_id = pm.id
              AND tp.payment_method_name_snapshot IS NULL
        ");

        // 4. total_cash_in & total_cash_out snapshots on cash_shifts
        Schema::table('cash_shifts', function (Blueprint $table) {
            if (!Schema::hasColumn('cash_shifts', 'total_cash_in')) {
                $table->decimal('total_cash_in', 12, 2)->default(0)->after('starting_cash');
            }
            if (!Schema::hasColumn('cash_shifts', 'total_cash_out')) {
                $table->decimal('total_cash_out', 12, 2)->default(0)->after('total_cash_in');
            }
        });

        // 5. Audit-safe void columns on expenses
        Schema::table('expenses', function (Blueprint $table) {
            if (!Schema::hasColumn('expenses', 'is_void')) {
                $table->boolean('is_void')->default(false)->after('notes');
            }
            if (!Schema::hasColumn('expenses', 'voided_at')) {
                $table->timestamp('voided_at')->nullable()->after('is_void');
            }
            if (!Schema::hasColumn('expenses', 'voided_by')) {
                $table->foreignId('voided_by')->nullable()->after('voided_at')->constrained('users')->restrictOnDelete();
            }
            if (!Schema::hasColumn('expenses', 'void_reason')) {
                $table->text('void_reason')->nullable()->after('voided_by');
            }
        });

        DB::statement('CREATE INDEX IF NOT EXISTS expenses_branch_void_date_idx ON expenses (branch_id, is_void, expense_date)');

        // 6. Tighten order_status_logs.user_id to ON DELETE RESTRICT
        $fk = DB::selectOne("
            SELECT tc.constraint_name
            FROM information_schema.table_constraints tc
            JOIN information_schema.key_column_usage kcu ON tc.constraint_name = kcu.constraint_name
            WHERE tc.table_name = 'order_status_logs'
              AND kcu.column_name = 'user_id'
              AND tc.constraint_type = 'FOREIGN KEY'
        ");
        if ($fk) {
            DB::statement("ALTER TABLE order_status_logs DROP CONSTRAINT \"{$fk->constraint_name}\"");
        }
        DB::statement('ALTER TABLE order_status_logs ADD CONSTRAINT order_status_logs_user_id_foreign FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT');
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS expenses_branch_void_date_idx');

        Schema::table('expenses', function (Blueprint $table) {
            if (Schema::hasColumn('expenses', 'voided_by')) {
                $table->dropForeign(['voided_by']);
            }
            $cols = array_values(array_filter(
                ['is_void', 'voided_at', 'voided_by', 'void_reason'],
                fn ($c) => Schema::hasColumn('expenses', $c)
            ));
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });

        Schema::table('cash_shifts', function (Blueprint $table) {
            $cols = array_values(array_filter(
                ['total_cash_in', 'total_cash_out'],
                fn ($c) => Schema::hasColumn('cash_shifts', $c)
            ));
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });

        Schema::table('transaction_payments', function (Blueprint $table) {
            if (Schema::hasColumn('transaction_payments', 'voided_by')) {
                $table->dropForeign(['voided_by']);
                $table->dropColumn('voided_by');
            }
            if (Schema::hasColumn('transaction_payments', 'payment_method_name_snapshot')) {
                $table->dropColumn('payment_method_name_snapshot');
            }
        });

        if (Schema::hasColumn('transaction_details', 'category_name_snapshot')) {
            Schema::table('transaction_details', function (Blueprint $table) {
                $table->dropColumn('category_name_snapshot');
            });
        }

        DB::statement('ALTER TABLE transactions DROP CONSTRAINT IF EXISTS chk_transactions_payment_status_valid');
        DB::statement('ALTER TABLE transactions DROP CONSTRAINT IF EXISTS chk_transactions_status_valid');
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
