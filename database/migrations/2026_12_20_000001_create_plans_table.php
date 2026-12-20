<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('plans')) {
            Schema::create('plans', function (Blueprint $table) {
                $table->id();
                $table->string('code', 50)->unique();
                $table->string('name', 100);
                $table->text('description')->nullable();
                $table->decimal('price_monthly', 14, 2)->default(0);
                $table->integer('max_branches')->default(1);
                $table->integer('max_users')->default(3);
                $table->json('allowed_modules');
                $table->json('allowed_features');
                $table->boolean('is_active')->default(true);
                $table->integer('sort_order')->default(0);
                $table->timestamps();
            });
        }

        $defaults = [
            [
                'code' => 'starter',
                'name' => 'Starter',
                'description' => 'Cocok untuk laundry rumahan / 1 outlet dengan tim kecil.',
                'price_monthly' => 50000,
                'max_branches' => 1,
                'max_users' => 3,
                'allowed_modules' => json_encode(['pos', 'orders', 'customers', 'packages', 'shifts', 'staff', 'settings']),
                'allowed_features' => json_encode([]),
                'is_active' => true,
                'sort_order' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'code' => 'bisnis',
                'name' => 'Bisnis',
                'description' => 'Untuk laundry berkembang hingga 3 cabang dengan laporan & pengeluaran.',
                'price_monthly' => 100000,
                'max_branches' => 3,
                'max_users' => 15,
                'allowed_modules' => json_encode(['pos', 'orders', 'customers', 'packages', 'shifts', 'expenses', 'reports', 'branches', 'staff', 'settings']),
                'allowed_features' => json_encode(['expenses']),
                'is_active' => true,
                'sort_order' => 2,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'code' => 'enterprise',
                'name' => 'Enterprise',
                'description' => 'Skala multi-cabang tanpa batas dengan semua modul & fitur lanjutan.',
                'price_monthly' => 250000,
                'max_branches' => 9999,
                'max_users' => 9999,
                'allowed_modules' => json_encode(['pos', 'orders', 'customers', 'packages', 'shifts', 'expenses', 'reports', 'branches', 'staff', 'settings']),
                'allowed_features' => json_encode(['expenses', 'points', 'whatsapp_auto']),
                'is_active' => true,
                'sort_order' => 3,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ];

        foreach ($defaults as $plan) {
            DB::table('plans')->updateOrInsert(['code' => $plan['code']], $plan);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('plans');
    }
};
