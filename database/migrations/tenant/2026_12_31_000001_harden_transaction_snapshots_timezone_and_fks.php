<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private array $timestamptzColumns = [
        'transactions' => ['entry_date', 'deadline', 'completion_date', 'pickup_date', 'payment_date', 'cancelled_at', 'created_at', 'updated_at'],
        'transaction_details' => ['created_at', 'updated_at'],
        'transaction_payments' => ['paid_at', 'voided_at', 'created_at', 'updated_at'],
        'order_status_logs' => ['created_at'],
        'cash_shifts' => ['opened_at', 'closed_at', 'created_at', 'updated_at'],
        'expenses' => ['voided_at', 'created_at', 'updated_at'],
    ];

    private array $restrictForeignKeys = [
        ['table' => 'transaction_details', 'constraint' => 'transaction_details_transaction_id_foreign', 'column' => 'transaction_id'],
        ['table' => 'transaction_payments', 'constraint' => 'transaction_payments_transaction_id_foreign', 'column' => 'transaction_id'],
        ['table' => 'order_status_logs', 'constraint' => 'order_status_logs_transaction_id_foreign', 'column' => 'transaction_id'],
    ];

    public function up(): void
    {
        // 1. Snapshot kolom proses, durasi, dan line_total pada transaction_details
        if (Schema::hasTable('transaction_details')) {
            Schema::table('transaction_details', function (Blueprint $table) {
                if (!Schema::hasColumn('transaction_details', 'service_type_name_snapshot')) {
                    $table->string('service_type_name_snapshot', 100)->nullable()->after('category_name_snapshot');
                }
                if (!Schema::hasColumn('transaction_details', 'duration_hours_snapshot')) {
                    $table->integer('duration_hours_snapshot')->nullable()->after('service_type_name_snapshot');
                }
                if (!Schema::hasColumn('transaction_details', 'line_total')) {
                    $table->decimal('line_total', 12, 2)->default(0)->after('subtotal');
                }
            });

            // Backfill baris transaksi yang sudah ada (jika ada)
            DB::statement("
                UPDATE transaction_details td
                SET
                    service_type_name_snapshot = COALESCE(td.service_type_name_snapshot, st.name),
                    duration_hours_snapshot = COALESCE(td.duration_hours_snapshot, p.duration_hours),
                    line_total = GREATEST(0, td.subtotal - COALESCE(td.discount_amount, 0))
                FROM packages p
                LEFT JOIN service_types st ON st.id = p.service_type_id
                WHERE td.package_id = p.id
            ");

            if (DB::getDriverName() === 'pgsql') {
                $hasCheck = DB::selectOne("SELECT 1 FROM pg_constraint WHERE conname = 'chk_transaction_details_line_total_valid'");
                if (!$hasCheck) {
                    DB::statement("ALTER TABLE transaction_details ADD CONSTRAINT chk_transaction_details_line_total_valid CHECK (discount_amount >= 0 AND line_total >= 0)");
                }
            }
        }

        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        // 2. Konversi timestamp without time zone -> timestamptz (zona waktu aplikasi: Asia/Makassar)
        $tz = config('app.timezone', 'Asia/Makassar');
        $safeTz = preg_replace('/[^A-Za-z0-9_\/+-]/', '', (string) $tz) ?: 'Asia/Makassar';

        foreach ($this->timestamptzColumns as $table => $columns) {
            if (!Schema::hasTable($table)) {
                continue;
            }
            foreach ($columns as $col) {
                $meta = DB::selectOne(
                    "SELECT data_type FROM information_schema.columns WHERE table_schema = 'public' AND table_name = ? AND column_name = ?",
                    [$table, $col]
                );
                if ($meta && $meta->data_type === 'timestamp without time zone') {
                    DB::statement(sprintf(
                        'ALTER TABLE "%s" ALTER COLUMN "%s" TYPE timestamptz USING "%s" AT TIME ZONE \'%s\'',
                        $table,
                        $col,
                        $col,
                        $safeTz
                    ));
                }
            }
        }

        // 3. Ubah ON DELETE CASCADE -> ON DELETE RESTRICT untuk melindungi ledger finansial & audit
        foreach ($this->restrictForeignKeys as $fk) {
            if (!Schema::hasTable($fk['table'])) {
                continue;
            }
            DB::statement(sprintf('ALTER TABLE "%s" DROP CONSTRAINT IF EXISTS "%s"', $fk['table'], $fk['constraint']));
            DB::statement(sprintf(
                'ALTER TABLE "%s" ADD CONSTRAINT "%s" FOREIGN KEY ("%s") REFERENCES "transactions"("id") ON DELETE RESTRICT',
                $fk['table'],
                $fk['constraint'],
                $fk['column']
            ));
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            foreach ($this->restrictForeignKeys as $fk) {
                if (!Schema::hasTable($fk['table'])) {
                    continue;
                }
                DB::statement(sprintf('ALTER TABLE "%s" DROP CONSTRAINT IF EXISTS "%s"', $fk['table'], $fk['constraint']));
                DB::statement(sprintf(
                    'ALTER TABLE "%s" ADD CONSTRAINT "%s" FOREIGN KEY ("%s") REFERENCES "transactions"("id") ON DELETE CASCADE',
                    $fk['table'],
                    $fk['constraint'],
                    $fk['column']
                ));
            }

            $tz = config('app.timezone', 'Asia/Makassar');
            $safeTz = preg_replace('/[^A-Za-z0-9_\/+-]/', '', (string) $tz) ?: 'Asia/Makassar';
            foreach ($this->timestamptzColumns as $table => $columns) {
                if (!Schema::hasTable($table)) {
                    continue;
                }
                foreach ($columns as $col) {
                    $meta = DB::selectOne(
                        "SELECT data_type FROM information_schema.columns WHERE table_schema = 'public' AND table_name = ? AND column_name = ?",
                        [$table, $col]
                    );
                    if ($meta && $meta->data_type === 'timestamp with time zone') {
                        DB::statement(sprintf(
                            'ALTER TABLE "%s" ALTER COLUMN "%s" TYPE timestamp without time zone USING "%s" AT TIME ZONE \'%s\'',
                            $table,
                            $col,
                            $col,
                            $safeTz
                        ));
                    }
                }
            }

            DB::statement('ALTER TABLE transaction_details DROP CONSTRAINT IF EXISTS chk_transaction_details_line_total_valid');
        }

        if (Schema::hasTable('transaction_details')) {
            Schema::table('transaction_details', function (Blueprint $table) {
                foreach (['service_type_name_snapshot', 'duration_hours_snapshot', 'line_total'] as $col) {
                    if (Schema::hasColumn('transaction_details', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
