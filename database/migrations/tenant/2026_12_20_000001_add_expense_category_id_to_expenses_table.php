<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('expenses', 'expense_category_id')) {
            Schema::table('expenses', function (Blueprint $table) {
                $table->foreignId('expense_category_id')
                    ->nullable()
                    ->after('expense_date')
                    ->constrained('expense_categories')
                    ->nullOnDelete();
            });
        }

        // 1. Backfill exact case-insensitive matches from expense_categories
        DB::statement("
            UPDATE expenses e
            SET expense_category_id = ec.id,
                category = ec.name
            FROM expense_categories ec
            WHERE e.expense_category_id IS NULL
              AND LOWER(TRIM(e.category)) = LOWER(TRIM(ec.name))
        ");

        // 2. Backfill renamed legacy 'Listrik & Air' -> 'Listrik' when 'Listrik & Air' no longer exists
        DB::statement("
            UPDATE expenses e
            SET expense_category_id = ec.id,
                category = ec.name
            FROM expense_categories ec
            WHERE e.expense_category_id IS NULL
              AND LOWER(TRIM(e.category)) = 'listrik & air'
              AND LOWER(TRIM(ec.name)) = 'listrik'
              AND NOT EXISTS (
                  SELECT 1 FROM expense_categories ec2 WHERE LOWER(TRIM(ec2.name)) = 'listrik & air'
              )
        ");
    }

    public function down(): void
    {
        if (Schema::hasColumn('expenses', 'expense_category_id')) {
            Schema::table('expenses', function (Blueprint $table) {
                $table->dropConstrainedForeignId('expense_category_id');
            });
        }
    }
};
