<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class TenantMasterDataSeeder extends Seeder
{
    /**
     * Import seluruh Master Data (Pelanggan, Paket, Kategori, Satuan, Tipe, Metode Bayar)
     * dari SQL Dump sistem lama (islx3544_islaundry_darmasaba.sql).
     */
    public function run(): void
    {
        $sqlPath = base_path('database-sistem-awal/islx3544_islaundry_darmasaba.sql');
        if (!file_exists($sqlPath)) {
            $this->command?->warn("File SQL dump tidak ditemukan di {$sqlPath}, melewati import master.");
            return;
        }

        $sql = file_get_contents($sqlPath);

        $branch = DB::table('branches')->first();
        $branchId = $branch ? $branch->id : 1;

        // 1. Kategori (m_kategori -> categories)
        $oldCats = $this->parseTableData($sql, 'm_kategori');
        foreach ($oldCats['rows'] as $r) {
            DB::table('categories')->updateOrInsert(
                ['id' => (int)$r['id_kategori']],
                ['name' => $r['nama_kategori'], 'updated_at' => now(), 'created_at' => now()]
            );
        }

        // 2. Tipe Layanan (m_tipe -> service_types)
        $oldTypes = $this->parseTableData($sql, 'm_tipe');
        foreach ($oldTypes['rows'] as $r) {
            DB::table('service_types')->updateOrInsert(
                ['id' => (int)$r['id_tipe']],
                ['name' => $r['nama_tipe'], 'updated_at' => now(), 'created_at' => now()]
            );
        }

        // 3. Satuan (m_satuan -> units)
        $oldUnits = $this->parseTableData($sql, 'm_satuan');
        foreach ($oldUnits['rows'] as $r) {
            DB::table('units')->updateOrInsert(
                ['id' => (int)$r['id_satuan']],
                ['name' => $r['nama_satuan'], 'updated_at' => now(), 'created_at' => now()]
            );
        }

        // 4. Metode Bayar (m_metode_bayar -> payment_methods)
        $oldMethods = $this->parseTableData($sql, 'm_metode_bayar');
        foreach ($oldMethods['rows'] as $r) {
            $name = match($r['nama']) {
                'Tunai' => 'Cash',
                default => $r['nama'],
            };
            DB::table('payment_methods')->updateOrInsert(
                ['id' => (int)$r['id']],
                [
                    'name' => $name,
                    'is_active' => (bool)($r['is_active'] ?? 1),
                    'updated_at' => now(),
                    'created_at' => now()
                ]
            );
        }

        // 5. Paket Layanan (m_paket_laundry -> packages)
        $oldPackages = $this->parseTableData($sql, 'm_paket_laundry');
        $typeMap = DB::table('service_types')->pluck('name', 'id')->toArray();

        foreach ($oldPackages['rows'] as $p) {
            $id = (int)$p['id_paket_laundry'];
            $catId = (int)$p['id_kategori'];
            $typeId = !empty($p['id_tipe']) ? (int)$p['id_tipe'] : null;
            $unitId = (int)$p['id_satuan'];
            $price = (float)($p['harga'] ?? 0);
            $duration = (int)($p['durasi_jam'] ?? 24);
            $rawName = trim($p['nama_paket']);

            // Format nama agar jelas jika generic ('Express', 'Satu hari', 'Reguler')
            if ($typeId && isset($typeMap[$typeId]) && in_array(strtolower($rawName), ['express', 'satu hari', 'reguler'])) {
                $formattedName = $typeMap[$typeId] . ' ' . ucfirst($rawName);
            } else {
                $formattedName = ucfirst($rawName);
            }

            DB::table('packages')->updateOrInsert(
                ['id' => $id],
                [
                    'category_id' => $catId,
                    'service_type_id' => $typeId,
                    'unit_id' => $unitId,
                    'name' => $formattedName,
                    'duration_hours' => $duration,
                    'price' => $price,
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );
        }

        // 6. Master Pelanggan (m_pelanggan -> customers)
        // Hanya import customer legacy jika tenant adalah 'islaundry' (mencegah kontaminasi data ke brand baru)
        if (tenant('id') === 'islaundry' || !tenant()) {
            $oldCustomers = $this->parseTableData($sql, 'm_pelanggan');

            foreach ($oldCustomers['rows'] as $c) {
                $id = (int)$c['id'];
                $name = trim($c['nama']);
                $rawPhone = trim($c['no_hp'] ?? '');
                $phone = $rawPhone;
                if (!empty($rawPhone) && str_starts_with($rawPhone, '8')) {
                    $phone = '0' . $rawPhone;
                }
                $address = !empty($c['alamat']) ? trim($c['alamat']) : null;
                $type = !empty($c['jenis_pelanggan']) ? strtolower(trim($c['jenis_pelanggan'])) : 'umum';
                $points = (int)($c['poin_member'] ?? 0);
                $active = (bool)($c['aktif'] ?? 1);

                DB::table('customers')->updateOrInsert(
                    ['id' => $id],
                    [
                        'branch_id' => $branchId,
                        'name' => $name,
                        'phone' => $phone ?: '0',
                        'address' => $address,
                        'customer_type' => $type,
                        'member_points' => $points,
                        'is_active' => $active,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]
                );

                // Audit saldo awal poin member jika ada poin
                if ($points > 0) {
                    $existingSum = (int) DB::table('point_ledger')->where('customer_id', $id)->sum('delta');
                    if ($existingSum !== $points) {
                        $diff = $points - $existingSum;
                        DB::table('point_ledger')->insert([
                            'customer_id' => $id,
                            'transaction_id' => null,
                            'type' => 'saldo_awal',
                            'delta' => $diff,
                            'balance_after' => $points,
                            'description' => 'Saldo awal migrasi master sistem lama',
                            'created_by' => null,
                            'created_at' => now(),
                        ]);
                    }
                }
            }
        }

        // 7. Reset sequences PostgreSQL
        $seqTables = [
            'categories',
            'service_types',
            'units',
            'payment_methods',
            'packages',
            'customers',
            'point_ledger',
        ];
        foreach ($seqTables as $st) {
            DB::statement("SELECT setval(pg_get_serial_sequence('{$st}', 'id'), (SELECT COALESCE(MAX(id), 1) FROM {$st}));");
        }
    }

    /**
     * Parser SQL Dump untuk mengekstrak baris data.
     */
    private function parseTableData(string $sql, string $tableName): array
    {
        $rows = [];
        $columns = [];
        if (preg_match("/INSERT INTO `{$tableName}`\s*\(([^)]+)\)\s*VALUES\s*(.+?);\s*(\n|--)/s", $sql, $m)) {
            $columns = array_map(function($c) { return trim($c, " `\t\n\r"); }, explode(',', $m[1]));
            $valuesBlock = $m[2];
            $tuples = preg_split("/\),\s*\(/s", trim($valuesBlock, " ()\r\n;"));
            foreach ($tuples as $tuple) {
                $row = str_getcsv($tuple, ",", "'", "\\");
                $item = [];
                foreach ($columns as $idx => $col) {
                    $val = $row[$idx] ?? null;
                    if ($val !== null) {
                        $val = trim($val);
                        if ($val === 'NULL' || $val === 'null') $val = null;
                    }
                    $item[$col] = $val;
                }
                $rows[] = $item;
            }
        }
        return ['columns' => $columns, 'rows' => $rows];
    }
}
