<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class TenantDatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Cabang Default (Darmasaba)
        $branch = DB::table('branches')->where('slug', 'darmasaba')->first();
        if (!$branch) {
            $branchId = DB::table('branches')->insertGetId([
                'name' => 'Cabang Darmasaba',
                'slug' => 'darmasaba',
                'phone' => '0859-2557-7677',
                'address' => 'Jln. Antasura Darmasaba, Badung, Bali',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } else {
            $branchId = $branch->id;
        }

        // 2. Config & Feature Toggles Default
        $configs = [
            'company_name' => 'IS LAUNDRY',
            'company_tagline' => 'Bersih, Cepat, Rapi',
            'company_phone' => '0859-2557-7677',
            'company_address' => 'Jln. Antasura Darmasaba, Badung',
            // Feature Toggles (Modular switches)
            'enable_point_system' => '1',
            'enable_expenses' => '1',
            'enable_auto_discounts' => '1',
            'enable_whatsapp_gateway' => '0', // 0 = Direct WA Web link (gratis)
            // Promo & Reward Defaults
            'reward_member_batas_poin' => '8',
            'reward_member_gratis_qty' => '3',
            'promo_opening_aktif' => '0',
            'promo_opening_gratis_qty' => '3',
            'promo_opening_label' => 'Promo Opening Gratis Cuci 3 Kg',
            'promo_daily_aktif' => '1',
            'promo_daily_min_kg' => '7',
            'promo_daily_gratis_qty' => '1',
            'promo_daily_label' => 'Promo Daily Minimal 7 Kg Gratis 1 Kg',
            'promo_sepatu_aktif' => '1',
            'promo_sepatu_min_pasang' => '5',
            'promo_sepatu_gratis_qty' => '1',
            'promo_sepatu_label' => 'Promo Sepatu 5 Pasang Gratis 1 Pasang',
        ];

        foreach ($configs as $key => $val) {
            DB::table('configs')->updateOrInsert(
                ['key' => $key],
                ['value' => $val, 'created_at' => now(), 'updated_at' => now()]
            );
        }

        // 3. User Karyawan Default (Owner, Admin Cabang, Kasir, Produksi)
        $defaultUsers = [
            [
                'branch_id' => null,
                'name' => 'Owner IS Laundry',
                'username' => 'owner',
                'password' => Hash::make('owner123'),
                'role' => 'owner',
                'pin' => '9999',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'branch_id' => $branchId,
                'name' => 'Admin Darmasaba',
                'username' => 'admin',
                'password' => Hash::make('admin123'),
                'role' => 'admin_cabang',
                'pin' => '1234',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'branch_id' => $branchId,
                'name' => 'Kasir Darmasaba',
                'username' => 'kasir',
                'password' => Hash::make('kasir123'),
                'role' => 'kasir',
                'pin' => '1234',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ];

        foreach ($defaultUsers as $u) {
            DB::table('users')->updateOrInsert(
                ['username' => $u['username']],
                $u
            );
        }

        // 4. Master Data Lengkap dari Sistem Lama (Kategori, Tipe, Satuan, Metode Bayar, 99 Paket, 170 Pelanggan)
        (new TenantMasterDataSeeder())->run();

        // 6. Master Modul & Hak Akses
        (new TenantModuleSeeder())->run();
    }
}
