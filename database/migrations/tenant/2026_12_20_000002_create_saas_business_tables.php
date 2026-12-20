<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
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
                $table->string('type', 30); // earn, redeem, adjust
                $table->string('description', 255);
                $table->timestamp('created_at')->useCurrent();
            });
        }

        if (!Schema::hasTable('activity_logs')) {
            Schema::create('activity_logs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('branch_id')->nullable()->constrained('branches')->nullOnDelete();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('user_name', 100)->nullable();
                $table->string('action', 100)->index();
                $table->string('subject_type', 100)->nullable();
                $table->unsignedBigInteger('subject_id')->nullable();
                $table->text('description');
                $table->string('ip_address', 45)->nullable();
                $table->timestamp('created_at')->useCurrent();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
        Schema::dropIfExists('poin_member_log');
        if (Schema::hasTable('customers') && Schema::hasColumn('customers', 'poin_member')) {
            Schema::table('customers', function (Blueprint $table) {
                $table->dropColumn('poin_member');
            });
        }
    }
};
