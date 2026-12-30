<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private array $legacyConfigKeys = [
        'enable_point_system',
        'promo_daily_aktif',
        'promo_daily_gratis_qty',
        'promo_daily_label',
        'promo_daily_min_kg',
        'promo_opening_aktif',
        'promo_opening_gratis_qty',
        'promo_opening_label',
        'promo_sepatu_aktif',
        'promo_sepatu_gratis_qty',
        'promo_sepatu_label',
        'promo_sepatu_min_pasang',
        'reward_member_batas_poin',
        'reward_member_gratis_qty',
    ];

    public function up(): void
    {
        Schema::dropIfExists('poin_member_log');

        if (Schema::hasTable('customers') && Schema::hasColumn('customers', 'poin_member')) {
            Schema::table('customers', function (Blueprint $table) {
                $table->dropColumn('poin_member');
            });
        }

        if (Schema::hasTable('configs')) {
            DB::table('configs')->whereIn('key', $this->legacyConfigKeys)->delete();
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('customers') && !Schema::hasColumn('customers', 'poin_member')) {
            Schema::table('customers', function (Blueprint $table) {
                $table->integer('poin_member')->default(0);
            });
        }

        if (!Schema::hasTable('poin_member_log')) {
            Schema::create('poin_member_log', function (Blueprint $table) {
                $table->id();
                $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
                $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
                $table->foreignId('transaction_id')->nullable()->constrained('transactions')->nullOnDelete();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->integer('delta');
                $table->integer('balance_after');
                $table->string('type', 30);
                $table->string('description', 255);
                $table->timestamp('created_at')->useCurrent();

                $table->index(['customer_id', 'created_at']);
                $table->index(['branch_id', 'created_at']);
            });
        }
    }
};
