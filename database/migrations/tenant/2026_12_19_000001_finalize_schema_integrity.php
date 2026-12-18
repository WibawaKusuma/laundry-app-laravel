<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Drop duplicate / overlapping indexes
        DB::statement('DROP INDEX IF EXISTS order_status_logs_trx_created_idx');
        DB::statement('DROP INDEX IF EXISTS transactions_branch_payment_status_idx');

        // 2. Scope idempotency_key uniqueness to branch (transactions) and transaction (payments)
        DB::statement('ALTER TABLE transactions DROP CONSTRAINT IF EXISTS transactions_idempotency_key_unique');
        DB::statement('DROP INDEX IF EXISTS transactions_idempotency_key_unique');
        DB::statement('CREATE UNIQUE INDEX IF NOT EXISTS transactions_branch_idempotency_unique ON transactions (branch_id, idempotency_key) WHERE idempotency_key IS NOT NULL');

        DB::statement('ALTER TABLE transaction_payments DROP CONSTRAINT IF EXISTS transaction_payments_idempotency_key_unique');
        DB::statement('DROP INDEX IF EXISTS transaction_payments_idempotency_key_unique');
        DB::statement('CREATE UNIQUE INDEX IF NOT EXISTS transaction_payments_trx_idempotency_unique ON transaction_payments (transaction_id, idempotency_key) WHERE idempotency_key IS NOT NULL');

        // 3. Add non-negative / positive CHECK constraints on transaction quantities & totals
        DB::statement('ALTER TABLE transactions DROP CONSTRAINT IF EXISTS chk_transactions_total_pieces_non_negative');
        DB::statement('ALTER TABLE transactions ADD CONSTRAINT chk_transactions_total_pieces_non_negative CHECK (total_pieces >= 0)');

        DB::statement('ALTER TABLE transaction_details DROP CONSTRAINT IF EXISTS chk_transaction_details_non_negative');
        DB::statement('ALTER TABLE transaction_details ADD CONSTRAINT chk_transaction_details_non_negative CHECK (qty > 0 AND price >= 0 AND subtotal >= 0)');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE transaction_details DROP CONSTRAINT IF EXISTS chk_transaction_details_non_negative');
        DB::statement('ALTER TABLE transactions DROP CONSTRAINT IF EXISTS chk_transactions_total_pieces_non_negative');

        DB::statement('DROP INDEX IF EXISTS transaction_payments_trx_idempotency_unique');
        DB::statement('CREATE UNIQUE INDEX IF NOT EXISTS transaction_payments_idempotency_key_unique ON transaction_payments (idempotency_key) WHERE idempotency_key IS NOT NULL');

        DB::statement('DROP INDEX IF EXISTS transactions_branch_idempotency_unique');
        DB::statement('CREATE UNIQUE INDEX IF NOT EXISTS transactions_idempotency_key_unique ON transactions (idempotency_key) WHERE idempotency_key IS NOT NULL');

        DB::statement('CREATE INDEX IF NOT EXISTS transactions_branch_payment_status_idx ON transactions (branch_id, payment_status)');
        DB::statement('CREATE INDEX IF NOT EXISTS order_status_logs_trx_created_idx ON order_status_logs (transaction_id, created_at)');
    }
};
