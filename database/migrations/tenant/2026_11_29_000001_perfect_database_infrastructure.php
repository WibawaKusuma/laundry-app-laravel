<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Upgrade infrastruktur database tenant ke standar Enterprise SaaS:
     * 1. Reset transaksi uji coba (data master & 173 pelanggan asli tetap utuh).
     * 2. Hapus tabel point_ledger & kolom promo/poin lama.
     * 3. Tambah snapshot nama pelanggan & paket pada nota.
     * 4. Ganti ON DELETE CASCADE -> ON DELETE RESTRICT pada seluruh relasi finansial & master.
     * 5. Lengkapi B-Tree index PostgreSQL & kolom void/shift pada arus kas.
     */
    public function up(): void
    {
        // 1. Bersihkan data operasional transaksi uji coba (Master Data TIDAK disentuh)
        DB::statement('TRUNCATE TABLE order_status_logs, transaction_payments, transaction_details, transactions, expenses, cash_shifts RESTART IDENTITY CASCADE');

        // 2. Hapus tabel point_ledger (poin member dihapus permanen)
        Schema::dropIfExists('point_ledger');

        // 3. Perbaiki tabel customers (kunci per cabang & hapus member_points)
        $defaultBranchId = DB::table('branches')->orderBy('id')->value('id');
        if ($defaultBranchId) {
            DB::table('customers')->whereNull('branch_id')->update(['branch_id' => $defaultBranchId]);
        }

        if (Schema::hasColumn('customers', 'member_points')) {
            Schema::table('customers', function (Blueprint $table) {
                $table->dropColumn('member_points');
            });
        }

        if ($defaultBranchId) {
            DB::statement('ALTER TABLE customers ALTER COLUMN branch_id SET NOT NULL');
        }
        $this->replaceForeignKey('customers', 'branch_id', 'branches', 'RESTRICT');
        $this->ensureIndex('customers', 'branch_id', 'customers_branch_id_index');
        $this->ensureIndex('customers', 'phone', 'customers_phone_index');
        $this->ensureCompositeIndex('customers', ['branch_id', 'is_active'], 'customers_branch_id_is_active_index');

        // 4. Perbaiki tabel transactions (hapus kolom promo/poin mati, tambah snapshot, perketat FK & default)
        $deadTrxCols = [
            'benefit_type',
            'benefit_description',
            'locked_promo_type',
            'locked_promo_min_qty',
            'locked_promo_free_qty',
            'locked_promo_unit',
            'locked_promo_label',
            'locked_reward_points_used',
            'locked_reward_free_qty',
            'snapshot_calculated_at',
            'processing_branch_id',
        ];
        $existingDeadTrxCols = array_values(array_filter($deadTrxCols, fn($c) => Schema::hasColumn('transactions', $c)));
        if (!empty($existingDeadTrxCols)) {
            $this->dropForeignKeyIfExists('transactions', 'processing_branch_id');
            Schema::table('transactions', function (Blueprint $table) use ($existingDeadTrxCols) {
                $table->dropColumn($existingDeadTrxCols);
            });
        }

        Schema::table('transactions', function (Blueprint $table) {
            if (!Schema::hasColumn('transactions', 'customer_name_snapshot')) {
                $table->string('customer_name_snapshot', 150)->nullable()->after('customer_type');
            }
            if (!Schema::hasColumn('transactions', 'customer_phone_snapshot')) {
                $table->string('customer_phone_snapshot', 30)->nullable()->after('customer_name_snapshot');
            }
            if (!Schema::hasColumn('transactions', 'promo_name_snapshot')) {
                $table->string('promo_name_snapshot', 150)->nullable()->after('discount_total');
            }
        });

        DB::statement("ALTER TABLE transactions ALTER COLUMN payment_status SET DEFAULT 'belum_lunas'");
        DB::statement("ALTER TABLE transactions ALTER COLUMN status SET DEFAULT 'antrian'");

        $this->replaceForeignKey('transactions', 'branch_id', 'branches', 'RESTRICT');
        $this->replaceForeignKey('transactions', 'customer_id', 'customers', 'RESTRICT');
        $this->ensureIndex('transactions', 'customer_id', 'transactions_customer_id_index');
        $this->ensureIndex('transactions', 'payment_date', 'transactions_payment_date_index');
        $this->ensureCompositeIndex('transactions', ['branch_id', 'entry_date'], 'transactions_branch_id_entry_date_index');

        // 5. Perbaiki tabel transaction_details (hapus qty duplikat, tambah snapshot, perketat FK & index)
        $deadDetailCols = ['qty_actual', 'qty_free', 'qty_charged'];
        $existingDeadDetailCols = array_values(array_filter($deadDetailCols, fn($c) => Schema::hasColumn('transaction_details', $c)));
        if (!empty($existingDeadDetailCols)) {
            Schema::table('transaction_details', function (Blueprint $table) use ($existingDeadDetailCols) {
                $table->dropColumn($existingDeadDetailCols);
            });
        }

        Schema::table('transaction_details', function (Blueprint $table) {
            if (!Schema::hasColumn('transaction_details', 'package_name_snapshot')) {
                $table->string('package_name_snapshot', 150)->nullable()->after('package_id');
            }
            if (!Schema::hasColumn('transaction_details', 'unit_name_snapshot')) {
                $table->string('unit_name_snapshot', 50)->nullable()->after('package_name_snapshot');
            }
        });

        $this->replaceForeignKey('transaction_details', 'package_id', 'packages', 'RESTRICT');
        $this->ensureIndex('transaction_details', 'transaction_id', 'transaction_details_transaction_id_index');
        $this->ensureIndex('transaction_details', 'package_id', 'transaction_details_package_id_index');

        // 6. Perbaiki tabel transaction_payments (audit void pembayaran & FK RESTRICT)
        Schema::table('transaction_payments', function (Blueprint $table) {
            if (!Schema::hasColumn('transaction_payments', 'is_void')) {
                $table->boolean('is_void')->default(false)->after('notes');
            }
            if (!Schema::hasColumn('transaction_payments', 'voided_at')) {
                $table->timestamp('voided_at')->nullable()->after('is_void');
            }
            if (!Schema::hasColumn('transaction_payments', 'void_reason')) {
                $table->text('void_reason')->nullable()->after('voided_at');
            }
        });

        $this->replaceForeignKey('transaction_payments', 'branch_id', 'branches', 'RESTRICT');
        $this->replaceForeignKey('transaction_payments', 'cashier_id', 'users', 'RESTRICT');
        $this->replaceForeignKey('transaction_payments', 'payment_method_id', 'payment_methods', 'RESTRICT');
        $this->ensureCompositeIndex('transaction_payments', ['branch_id', 'is_void', 'paid_at'], 'trx_payments_branch_void_paid_index');

        // 7. Perbaiki tabel expenses (link ke cash_shift_id & payment_method_id agar laci kasir akurat)
        Schema::table('expenses', function (Blueprint $table) {
            if (!Schema::hasColumn('expenses', 'cash_shift_id')) {
                $table->foreignId('cash_shift_id')->nullable()->after('user_id')->constrained('cash_shifts')->nullOnDelete();
            }
            if (!Schema::hasColumn('expenses', 'payment_method_id')) {
                $table->foreignId('payment_method_id')->nullable()->after('cash_shift_id')->constrained('payment_methods')->restrictOnDelete();
            }
        });

        $this->replaceForeignKey('expenses', 'branch_id', 'branches', 'RESTRICT');
        $this->replaceForeignKey('expenses', 'user_id', 'users', 'RESTRICT');
        $this->ensureIndex('expenses', 'cash_shift_id', 'expenses_cash_shift_id_index');

        // 8. Perketat FK cash_shifts & packages + index katalog
        $this->replaceForeignKey('cash_shifts', 'branch_id', 'branches', 'RESTRICT');
        $this->replaceForeignKey('cash_shifts', 'user_id', 'users', 'RESTRICT');
        $this->replaceForeignKey('packages', 'category_id', 'categories', 'RESTRICT');
        $this->replaceForeignKey('packages', 'unit_id', 'units', 'RESTRICT');
        $this->ensureCompositeIndex('packages', ['category_id', 'is_active'], 'packages_category_active_index');
        $this->ensureIndex('packages', 'unit_id', 'packages_unit_id_index');
    }

    public function down(): void
    {
        // Forward-only infrastructure perfection migration
    }

    private function dropForeignKeyIfExists(string $table, string $column): void
    {
        $constraints = DB::select("
            SELECT tc.constraint_name
            FROM information_schema.table_constraints AS tc
            JOIN information_schema.key_column_usage AS kcu
              ON tc.constraint_name = kcu.constraint_name
             AND tc.table_schema = kcu.table_schema
            WHERE tc.constraint_type = 'FOREIGN KEY'
              AND tc.table_schema = 'public'
              AND tc.table_name = ?
              AND kcu.column_name = ?
        ", [$table, $column]);

        foreach ($constraints as $c) {
            DB::statement("ALTER TABLE \"{$table}\" DROP CONSTRAINT IF EXISTS \"{$c->constraint_name}\"");
        }
    }

    private function replaceForeignKey(string $table, string $column, string $refTable, string $onDelete): void
    {
        $this->dropForeignKeyIfExists($table, $column);
        $constraintName = "{$table}_{$column}_foreign";
        DB::statement("ALTER TABLE \"{$table}\" ADD CONSTRAINT \"{$constraintName}\" FOREIGN KEY (\"{$column}\") REFERENCES \"{$refTable}\" (\"id\") ON DELETE {$onDelete}");
    }

    private function ensureIndex(string $table, string $column, string $indexName): void
    {
        DB::statement("CREATE INDEX IF NOT EXISTS \"{$indexName}\" ON \"{$table}\" (\"{$column}\")");
    }

    private function ensureCompositeIndex(string $table, array $columns, string $indexName): void
    {
        $cols = implode('", "', $columns);
        DB::statement("CREATE INDEX IF NOT EXISTS \"{$indexName}\" ON \"{$table}\" (\"{$cols}\")");
    }
};
