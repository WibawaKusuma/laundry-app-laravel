<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class TenantModuleSeeder extends Seeder
{
    public const MODULES = [
        [
            'code' => 'pos',
            'name' => 'Kasir POS',
            'description' => 'Transaksi penjualan, timbangan kasir, cetak struk nota & pembayaran',
            'group' => 'Operasional',
            'icon' => 'ShoppingBag',
            'sort_order' => 1,
        ],
        [
            'code' => 'orders',
            'name' => 'Pelacakan Order',
            'description' => 'Workflow antrian, cuci, kering, setrika, siap ambil & tracking',
            'group' => 'Operasional',
            'icon' => 'Kanban',
            'sort_order' => 2,
        ],
        [
            'code' => 'shifts',
            'name' => 'Shift Kasir',
            'description' => 'Buka tutup shift kasir, modal awal kas laci & rekonsiliasi fisik',
            'group' => 'Operasional',
            'icon' => 'Coins',
            'sort_order' => 3,
        ],
        [
            'code' => 'expenses',
            'name' => 'Pengeluaran',
            'description' => 'Pencatatan biaya harian operasional cabang (deterjen, listrik, utilitas)',
            'group' => 'Keuangan',
            'icon' => 'Receipt',
            'sort_order' => 4,
        ],
        [
            'code' => 'reports',
            'name' => 'Laporan Keuangan',
            'description' => 'Laporan omzet, biaya, laba/rugi, dan breakdown penjualan',
            'group' => 'Keuangan',
            'icon' => 'FileText',
            'sort_order' => 5,
        ],
        [
            'code' => 'customers',
            'name' => 'Data Pelanggan',
            'description' => 'Master database pelanggan, riwayat cucian, saldo poin & tier member',
            'group' => 'Master Data',
            'icon' => 'Users',
            'sort_order' => 6,
        ],
        [
            'code' => 'packages',
            'name' => 'Paket Layanan',
            'description' => 'Katalog tarif layanan cuci kiloan, satuan, dan durasi pengerjaan',
            'group' => 'Master Data',
            'icon' => 'Tag',
            'sort_order' => 7,
        ],
        [
            'code' => 'settings',
            'name' => 'Pengaturan Layanan',
            'description' => 'Master kategori pakaian, tipe pengerjaan, dan satuan ukur',
            'group' => 'Master Data',
            'icon' => 'Sliders',
            'sort_order' => 8,
        ],
        [
            'code' => 'staff',
            'name' => 'Karyawan / Staf',
            'description' => 'Manajemen staf karyawan, kredensial login, dan hak akses per modul',
            'group' => 'Manajemen',
            'icon' => 'UserCheck',
            'sort_order' => 9,
        ],
        [
            'code' => 'branches',
            'name' => 'Kelola Cabang',
            'description' => 'Manajemen multi-cabang outlet dan kuota paket SaaS',
            'group' => 'Manajemen',
            'icon' => 'Store',
            'sort_order' => 10,
        ],
    ];

    public function run(): void
    {
        foreach (self::MODULES as $mod) {
            DB::table('modules')->updateOrInsert(
                ['code' => $mod['code']],
                [
                    'name' => $mod['name'],
                    'description' => $mod['description'],
                    'group' => $mod['group'],
                    'icon' => $mod['icon'],
                    'sort_order' => $mod['sort_order'],
                    'updated_at' => now(),
                    'created_at' => now(),
                ]
            );
        }

        $users = DB::table('users')->get();
        foreach ($users as $user) {
            $defaultPermissions = match ($user->role) {
                'owner' => array_column(self::MODULES, 'code'),
                'admin_cabang' => ['pos', 'orders', 'shifts', 'expenses', 'reports', 'customers', 'packages', 'staff'],
                'kasir' => ['pos', 'orders', 'shifts', 'customers'],
                'produksi' => ['orders'],
                default => ['pos', 'orders'],
            };

            foreach ($defaultPermissions as $code) {
                DB::table('user_permissions')->insertOrIgnore([
                    'user_id' => $user->id,
                    'module_code' => $code,
                    'created_at' => now(),
                ]);
            }
        }
    }
}
