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
        $branchId = DB::table('branches')->insertGetId([
            'name' => 'Cabang Darmasaba',
            'slug' => 'darmasaba',
            'phone' => '0859-2557-7677',
            'address' => 'Jln. Antasura Darmasaba, Badung, Bali',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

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
            DB::table('configs')->insert([
                'key' => $key,
                'value' => $val,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // 3. User Karyawan Default (Owner, Admin Cabang, Kasir, Produksi)
        DB::table('users')->insert([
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
        ]);

        // 4. Master Kategori
        $katOutlet = DB::table('categories')->insertGetId(['name' => 'Outlet', 'created_at' => now(), 'updated_at' => now()]);
        $katAntar = DB::table('categories')->insertGetId(['name' => 'Antar Jemput', 'created_at' => now(), 'updated_at' => now()]);
        $katKhusus = DB::table('categories')->insertGetId(['name' => 'Satuan Khusus', 'created_at' => now(), 'updated_at' => now()]);

        // 5. Master Tipe Layanan
        $tipeCuciKomplit = DB::table('service_types')->insertGetId(['name' => 'Cuci Komplit', 'created_at' => now(), 'updated_at' => now()]);
        $tipeCuciLipat = DB::table('service_types')->insertGetId(['name' => 'Cuci Lipat', 'created_at' => now(), 'updated_at' => now()]);
        $tipeSetrika = DB::table('service_types')->insertGetId(['name' => 'Setrika', 'created_at' => now(), 'updated_at' => now()]);

        // 6. Master Satuan
        $satKg = DB::table('units')->insertGetId(['name' => 'kg', 'created_at' => now(), 'updated_at' => now()]);
        $satPcs = DB::table('units')->insertGetId(['name' => 'pcs', 'created_at' => now(), 'updated_at' => now()]);
        $satPasang = DB::table('units')->insertGetId(['name' => 'pasang', 'created_at' => now(), 'updated_at' => now()]);

        // 7. Master Metode Bayar
        DB::table('payment_methods')->insert([
            ['name' => 'Cash', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Transfer / QRIS', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
        ]);

        // 8. Paket Layanan Default dari IS Laundry
        $packages = [
            [
                'category_id' => $katOutlet,
                'service_type_id' => $tipeCuciKomplit,
                'unit_id' => $satKg,
                'name' => 'Cuci Komplit Reguler',
                'duration_hours' => 48,
                'price' => 7000,
                'is_active' => true,
            ],
            [
                'category_id' => $katOutlet,
                'service_type_id' => $tipeCuciKomplit,
                'unit_id' => $satKg,
                'name' => 'Cuci Komplit Satu Hari',
                'duration_hours' => 24,
                'price' => 10000,
                'is_active' => true,
            ],
            [
                'category_id' => $katOutlet,
                'service_type_id' => $tipeCuciKomplit,
                'unit_id' => $satKg,
                'name' => 'Cuci Komplit Express',
                'duration_hours' => 6,
                'price' => 12000,
                'is_active' => true,
            ],
            [
                'category_id' => $katOutlet,
                'service_type_id' => $tipeCuciLipat,
                'unit_id' => $satKg,
                'name' => 'Cuci Lipat Reguler',
                'duration_hours' => 48,
                'price' => 5000,
                'is_active' => true,
            ],
            [
                'category_id' => $katOutlet,
                'service_type_id' => $tipeSetrika,
                'unit_id' => $satKg,
                'name' => 'Setrika Reguler',
                'duration_hours' => 48,
                'price' => 4000,
                'is_active' => true,
            ],
            [
                'category_id' => $katKhusus,
                'service_type_id' => null,
                'unit_id' => $satPasang,
                'name' => 'Cuci Sepatu Standard',
                'duration_hours' => 48,
                'price' => 25000,
                'is_active' => true,
            ],
        ];

        foreach ($packages as $pkg) {
            $pkg['created_at'] = now();
            $pkg['updated_at'] = now();
            DB::table('packages')->insert($pkg);
        }
    }
}
