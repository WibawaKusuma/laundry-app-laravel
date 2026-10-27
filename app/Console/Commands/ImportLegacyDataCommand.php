<?php

namespace App\Console\Commands;

use App\Models\Tenant;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ImportLegacyDataCommand extends Command
{
    protected $signature = 'tenant:import-legacy 
                            {tenant=islaundry : Slug tenant tujuan} 
                            {--sql=database-sistem-awal/islx3544_islaundry_darmasaba.sql : File SQL dump} 
                            {--branch=Darmasaba : Nama cabang utama}';

    protected $description = 'Import dan normalisasi data lama CI3 (SQL dump) ke database tenant PostgreSQL';

    public function handle(): int
    {
        $tenantId = $this->argument('tenant');
        $sqlPath = base_path($this->option('sql'));
        $branchName = $this->option('branch');

        if (!file_exists($sqlPath)) {
            $this->error("File SQL tidak ditemukan: {$sqlPath}");
            return 1;
        }

        $tenant = Tenant::find($tenantId);
        if (!$tenant) {
            $this->error("Tenant '{$tenantId}' tidak ditemukan di database central!");
            return 1;
        }

        $this->info("=== MEMULAI IMPORT DATA LEGACY KE TENANT: {$tenantId} ===");
        tenancy()->initialize($tenant);
        $this->info("Koneksi dialihkan ke DB Tenant: " . DB::connection()->getDatabaseName());

        $sqlContent = file_get_contents($sqlPath);

        // 1. Cabang
        $branch = DB::table('branches')->where('slug', Str::slug($branchName))->first();
        if (!$branch) {
            $branchId = DB::table('branches')->insertGetId([
                'name' => $branchName,
                'slug' => Str::slug($branchName),
                'phone' => '0859-2557-7677',
                'address' => 'Jln, Antasura Darmasaba, Badung',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } else {
            $branchId = $branch->id;
        }
        $this->info("Cabang terikat: ID {$branchId} ({$branchName})");

        // 2. Import Master Tables
        $this->importConfigs($sqlContent);
        $this->importCategories($sqlContent);
        $this->importServiceTypes($sqlContent);
        $this->importUnits($sqlContent);
        $this->importPaymentMethods($sqlContent);
        $this->importPackages($sqlContent);
        $this->importCustomers($sqlContent, $branchId);
        $this->importExpenses($sqlContent, $branchId);
        $this->importTransactions($sqlContent, $branchId);
        $this->importPointLedger($sqlContent);

        $this->info("\n=== IMPORT DATA LEGACY SELESAI DENGAN SUKSES! ===");
        $this->printSummary($branchId);

        return 0;
    }

    private function parseInsertRows(string $sql, string $tableName): array
    {
        // Regex to extract INSERT INTO `table` (...) VALUES (...);
        $pattern = "/INSERT INTO `{$tableName}`[^V]+VALUES\s*(.*?);/s";
        if (!preg_match_all($pattern, $sql, $matches)) {
            return [];
        }

        $allRows = [];
        foreach ($matches[1] as $valuesBlock) {
            // Split tuples by "),(" taking into account strings
            $tuples = preg_split("/\),\s*\(/s", trim($valuesBlock, " ()\r\n;"));
            foreach ($tuples as $tuple) {
                // Parse CSV respecting single quotes
                $allRows[] = str_getcsv($tuple, ",", "'", "\\");
            }
        }

        return $allRows;
    }

    private function cleanVal($val)
    {
        if ($val === null) return null;
        $t = trim((string)$val);
        if ($t === 'NULL' || $t === 'null') return null;
        return $t;
    }

    private function importConfigs(string $sql): void
    {
        $rows = $this->parseInsertRows($sql, 'config');
        $count = 0;
        foreach ($rows as $r) {
            if (count($r) < 3) continue;
            $key = $this->cleanVal($r[1]);
            $val = $this->cleanVal($r[2]);
            if ($key) {
                DB::table('configs')->updateOrInsert(
                    ['key' => $key],
                    ['value' => $val, 'updated_at' => now()]
                );
                $count++;
            }
        }
        $this->line("-> Configs diimpor: {$count} baris");
    }

    private function importCategories(string $sql): void
    {
        $rows = $this->parseInsertRows($sql, 'm_kategori');
        $count = 0;
        foreach ($rows as $r) {
            if (count($r) < 2) continue;
            $id = (int)$this->cleanVal($r[0]);
            $name = $this->cleanVal($r[1]);
            DB::table('categories')->updateOrInsert(
                ['id' => $id],
                ['name' => $name, 'created_at' => now(), 'updated_at' => now()]
            );
            $count++;
        }
        // Update sequence PostgreSQL
        DB::statement("SELECT setval(pg_get_serial_sequence('categories', 'id'), COALESCE(MAX(id), 1)) FROM categories;");
        $this->line("-> Categories diimpor: {$count} baris");
    }

    private function importServiceTypes(string $sql): void
    {
        $rows = $this->parseInsertRows($sql, 'm_tipe');
        $count = 0;
        foreach ($rows as $r) {
            if (count($r) < 2) continue;
            $id = (int)$this->cleanVal($r[0]);
            $name = $this->cleanVal($r[1]);
            DB::table('service_types')->updateOrInsert(
                ['id' => $id],
                ['name' => $name, 'created_at' => now(), 'updated_at' => now()]
            );
            $count++;
        }
        DB::statement("SELECT setval(pg_get_serial_sequence('service_types', 'id'), COALESCE(MAX(id), 1)) FROM service_types;");
        $this->line("-> Service Types diimpor: {$count} baris");
    }

    private function importUnits(string $sql): void
    {
        $rows = $this->parseInsertRows($sql, 'm_satuan');
        $count = 0;
        foreach ($rows as $r) {
            if (count($r) < 2) continue;
            $id = (int)$this->cleanVal($r[0]);
            $name = $this->cleanVal($r[1]);
            DB::table('units')->updateOrInsert(
                ['id' => $id],
                ['name' => $name, 'created_at' => now(), 'updated_at' => now()]
            );
            $count++;
        }
        DB::statement("SELECT setval(pg_get_serial_sequence('units', 'id'), COALESCE(MAX(id), 1)) FROM units;");
        $this->line("-> Units diimpor: {$count} baris");
    }

    private function importPaymentMethods(string $sql): void
    {
        $rows = $this->parseInsertRows($sql, 'm_metode_bayar');
        $count = 0;
        foreach ($rows as $r) {
            if (count($r) < 2) continue;
            $id = (int)$this->cleanVal($r[0]);
            $name = $this->cleanVal($r[1]);
            $active = (bool)($this->cleanVal($r[2] ?? '1'));
            DB::table('payment_methods')->updateOrInsert(
                ['id' => $id],
                ['name' => $name, 'is_active' => $active, 'created_at' => now(), 'updated_at' => now()]
            );
            $count++;
        }
        DB::statement("SELECT setval(pg_get_serial_sequence('payment_methods', 'id'), COALESCE(MAX(id), 1)) FROM payment_methods;");
        $this->line("-> Payment Methods diimpor: {$count} baris");
    }

    private function importPackages(string $sql): void
    {
        $rows = $this->parseInsertRows($sql, 'm_paket_laundry');
        $count = 0;
        foreach ($rows as $r) {
            if (count($r) < 7) continue;
            $id = (int)$this->cleanVal($r[0]);
            $catId = (int)$this->cleanVal($r[1]);
            $typeId = $this->cleanVal($r[2]) ? (int)$this->cleanVal($r[2]) : null;
            $name = $this->cleanVal($r[3]);
            $unitId = (int)$this->cleanVal($r[4]);
            $price = (float)$this->cleanVal($r[5]);
            $duration = (int)($this->cleanVal($r[6]) ?: 24);

            DB::table('packages')->updateOrInsert(
                ['id' => $id],
                [
                    'category_id' => $catId,
                    'service_type_id' => $typeId,
                    'unit_id' => $unitId,
                    'name' => $name,
                    'price' => $price,
                    'duration_hours' => $duration,
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );
            $count++;
        }
        DB::statement("SELECT setval(pg_get_serial_sequence('packages', 'id'), COALESCE(MAX(id), 1)) FROM packages;");
        $this->line("-> Packages diimpor: {$count} baris");
    }

    private function importCustomers(string $sql, int $branchId): void
    {
        $rows = $this->parseInsertRows($sql, 'm_pelanggan');
        $count = 0;
        foreach ($rows as $r) {
            if (count($r) < 6) continue;
            $id = (int)$this->cleanVal($r[0]);
            $name = $this->cleanVal($r[1]);
            $address = $this->cleanVal($r[2]);
            $phone = $this->cleanVal($r[3]) ?: '0';
            $active = (bool)($this->cleanVal($r[4]) ?? '1');
            $type = $this->cleanVal($r[5]) ?: 'umum';
            $points = (int)($this->cleanVal($r[6] ?? '0'));

            DB::table('customers')->updateOrInsert(
                ['id' => $id],
                [
                    'branch_id' => $branchId,
                    'name' => $name,
                    'address' => $address,
                    'phone' => $phone,
                    'is_active' => $active,
                    'customer_type' => $type,
                    'member_points' => $points,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );
            $count++;
        }
        DB::statement("SELECT setval(pg_get_serial_sequence('customers', 'id'), COALESCE(MAX(id), 1)) FROM customers;");
        $this->line("-> Customers diimpor: {$count} baris");
    }

    private function importPointLedger(string $sql): void
    {
        $rows = $this->parseInsertRows($sql, 'poin_member_log');
        $count = 0;
        foreach ($rows as $r) {
            if (count($r) < 7) continue;
            $id = (int)$this->cleanVal($r[0]);
            $customerId = (int)$this->cleanVal($r[1]);
            $txId = $this->cleanVal($r[2]) ? (int)$this->cleanVal($r[2]) : null;
            $type = $this->cleanVal($r[3]);
            $delta = (int)$this->cleanVal($r[4]);
            $balanceAfter = (int)$this->cleanVal($r[5]);
            $desc = $this->cleanVal($r[6]);
            $createdAt = $this->cleanVal($r[8] ?? now()->toDateTimeString());

            if ($customerId && !DB::table('customers')->where('id', $customerId)->exists()) {
                continue;
            }

            if ($txId && !DB::table('transactions')->where('id', $txId)->exists()) {
                $txId = null;
            }

            DB::table('point_ledger')->updateOrInsert(
                ['id' => $id],
                [
                    'customer_id' => $customerId,
                    'transaction_id' => $txId,
                    'type' => $type,
                    'delta' => $delta,
                    'balance_after' => $balanceAfter,
                    'description' => $desc,
                    'created_at' => $createdAt,
                ]
            );
            $count++;
        }
        DB::statement("SELECT setval(pg_get_serial_sequence('point_ledger', 'id'), COALESCE(MAX(id), 1)) FROM point_ledger;");
        $this->line("-> Point Ledger diimpor: {$count} baris");
    }

    private function importExpenses(string $sql, int $branchId): void
    {
        $rows = $this->parseInsertRows($sql, 'pengeluaran');
        $owner = DB::table('users')->where('role', 'owner')->first() ?? DB::table('users')->first();
        $userId = $owner ? $owner->id : null;
        $count = 0;

        foreach ($rows as $r) {
            if (count($r) < 4) continue;
            $id = (int)$this->cleanVal($r[0]);
            $date = $this->cleanVal($r[1]);
            $desc = $this->cleanVal($r[2]);
            $amount = (float)$this->cleanVal($r[3]);
            $notes = $this->cleanVal($r[4] ?? '');

            // Auto-categorize
            $descLower = strtolower($desc);
            $cat = 'Operasional';
            if (str_contains($descLower, 'gas') || str_contains($descLower, 'listrik') || str_contains($descLower, 'wifi') || str_contains($descLower, 'pdam')) {
                $cat = 'Utilitas';
            } elseif (str_contains($descLower, 'gaji') || str_contains($descLower, 'frelance')) {
                $cat = 'Gaji';
            } elseif (str_contains($descLower, 'chemicel') || str_contains($descLower, 'plastik') || str_contains($descLower, 'plester')) {
                $cat = 'Bahan Baku';
            } elseif (str_contains($descLower, 'service') || str_contains($descLower, 'mesin') || str_contains($descLower, 'spare part')) {
                $cat = 'Maintenance';
            }

            DB::table('expenses')->updateOrInsert(
                ['id' => $id],
                [
                    'branch_id' => $branchId,
                    'user_id' => $userId,
                    'expense_date' => $date,
                    'category' => $cat,
                    'description' => $desc,
                    'amount' => $amount,
                    'notes' => $notes,
                    'created_at' => $date . ' 12:00:00',
                    'updated_at' => $date . ' 12:00:00',
                ]
            );
            $count++;
        }
        DB::statement("SELECT setval(pg_get_serial_sequence('expenses', 'id'), COALESCE(MAX(id), 1)) FROM expenses;");
        $this->line("-> Expenses diimpor & dikategorisasi: {$count} baris");
    }

    private function importTransactions(string $sql, int $branchId): void
    {
        $owner = DB::table('users')->where('role', 'owner')->first() ?? DB::table('users')->first();
        $fallbackCashierId = $owner ? $owner->id : null;

        $txRows = $this->parseInsertRows($sql, 'transaksi');
        $txCount = 0;

        foreach ($txRows as $r) {
            if (count($r) < 13) continue;
            $id = (int)$this->cleanVal($r[0]);
            $code = $this->cleanVal($r[1]);
            $cust = (int)$this->cleanVal($r[2]);
            $custType = $this->cleanVal($r[3]) ?: 'umum';
            $tglMasuk = $this->cleanVal($r[4]) ?: now()->toDateTimeString();
            $deadline = $this->cleanVal($r[5]) ?: now()->addDays(2)->toDateTimeString();
            $tglSelesai = $this->cleanVal($r[6]);
            $tglBayar = $this->cleanVal($r[7]);
            $tglAmbil = $this->cleanVal($r[8]);
            $status = $this->cleanVal($r[9]) ?: 'Baru';
            $dibayar = $this->cleanVal($r[10]) ?: 'Belum Dibayar';
            $metode = $this->cleanVal($r[11]) ? (int)$this->cleanVal($r[11]) : 1;
            $subtotalNormal = (float)($this->cleanVal($r[31] ?? '0'));
            $diskonTotal = (float)($this->cleanVal($r[32] ?? '0'));
            $totalAkhir = (float)($this->cleanVal($r[33] ?? '0'));
            $benefitTipe = $this->cleanVal($r[34] ?? null);
            $benefitKet = $this->cleanVal($r[35] ?? null);
            $batalAt = $this->cleanVal($r[28] ?? null);
            $alasanBatal = $this->cleanVal($r[30] ?? null);

            if (!DB::table('customers')->where('id', $cust)->exists()) {
                continue;
            }

            $paidAmount = ($dibayar === 'Sudah Dibayar') ? $totalAkhir : 0.0;

            DB::table('transactions')->updateOrInsert(
                ['id' => $id],
                [
                    'branch_id' => $branchId,
                    'invoice_code' => $code,
                    'customer_id' => $cust,
                    'customer_type' => $custType,
                    'entry_date' => $tglMasuk,
                    'deadline' => $deadline,
                    'completion_date' => $tglSelesai,
                    'payment_date' => $tglBayar,
                    'pickup_date' => $tglAmbil,
                    'status' => $status,
                    'payment_status' => $dibayar,
                    'payment_method_id' => $metode,
                    'cashier_id' => $fallbackCashierId,
                    'subtotal_normal' => $subtotalNormal,
                    'discount_total' => $diskonTotal,
                    'grand_total' => $totalAkhir,
                    'paid_amount' => $paidAmount,
                    'change_amount' => 0.0,
                    'benefit_type' => $benefitTipe,
                    'benefit_description' => $benefitKet,
                    'cancelled_at' => $batalAt,
                    'cancel_reason' => $alasanBatal,
                    'created_at' => $tglMasuk,
                    'updated_at' => $tglAmbil ?: ($tglSelesai ?: $tglMasuk),
                ]
            );
            $txCount++;
        }
        DB::statement("SELECT setval(pg_get_serial_sequence('transactions', 'id'), COALESCE(MAX(id), 1)) FROM transactions;");
        $this->line("-> Transaksi diimpor: {$txCount} baris");

        // Import Details
        $detailRows = $this->parseInsertRows($sql, 'transaksi_detail');
        $detCount = 0;

        foreach ($detailRows as $d) {
            if (count($d) < 5) continue;
            $detId = (int)$this->cleanVal($d[0]);
            $txId = (int)$this->cleanVal($d[1]);
            $pkgId = (int)$this->cleanVal($d[2]);
            $qty = (float)$this->cleanVal($d[3]);
            $price = (float)$this->cleanVal($d[4]);
            $rawKet = $this->cleanVal($d[5] ?? null);
            $batal = (bool)($this->cleanVal($d[6] ?? '0'));

            if (!DB::table('transactions')->where('id', $txId)->exists() || !DB::table('packages')->where('id', $pkgId)->exists()) {
                continue;
            }

            // Parse legacy JSON in keterangan
            $actualQty = $qty;
            $freeQty = 0.0;
            $chargedQty = $qty;
            $customerNotes = null;

            if ($rawKet && str_starts_with($rawKet, '{')) {
                $json = json_decode($rawKet, true);
                if (is_array($json)) {
                    $actualQty = (float)($json['actual_qty'] ?? $qty);
                    $freeQty = (float)($json['free_qty'] ?? 0);
                    $chargedQty = (float)($json['charged_qty'] ?? $qty);
                    $customerNotes = $json['customer_notes'] ?? null;
                }
            } else {
                $customerNotes = $rawKet;
            }

            $discountAmount = $freeQty * $price;
            $subtotal = $qty * $price;

            DB::table('transaction_details')->updateOrInsert(
                ['id' => $detId],
                [
                    'transaction_id' => $txId,
                    'package_id' => $pkgId,
                    'qty' => $qty,
                    'price' => $price,
                    'subtotal' => $subtotal,
                    'qty_actual' => $actualQty,
                    'qty_free' => $freeQty,
                    'qty_charged' => $chargedQty,
                    'discount_amount' => $discountAmount,
                    'customer_notes' => $customerNotes,
                    'is_cancelled' => $batal,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );
            $detCount++;
        }
        DB::statement("SELECT setval(pg_get_serial_sequence('transaction_details', 'id'), COALESCE(MAX(id), 1)) FROM transaction_details;");
        $this->line("-> Rincian Transaksi Detail diimpor & dinormalisasi: {$detCount} baris");
    }

    private function printSummary(int $branchId): void
    {
        $this->table(
            ['Tabel', 'Total Baris di PostgreSQL'],
            [
                ['Branches', DB::table('branches')->count()],
                ['Customers', DB::table('customers')->count()],
                ['Packages', DB::table('packages')->count()],
                ['Transactions', DB::table('transactions')->count()],
                ['Transaction Details', DB::table('transaction_details')->count()],
                ['Point Ledger Entries', DB::table('point_ledger')->count()],
                ['Expenses', DB::table('expenses')->count()],
            ]
        );
    }
}
