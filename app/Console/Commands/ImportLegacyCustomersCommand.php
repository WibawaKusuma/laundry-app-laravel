<?php

namespace App\Console\Commands;

use App\Models\Tenant;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ImportLegacyCustomersCommand extends Command
{
    protected $signature = 'laundry:import-legacy-customers
        {path : Path ke file SQL dump (berisi INSERT INTO `m_pelanggan`)}
        {--tenant=islaundry : ID tenant tujuan}
        {--branch=1 : ID cabang tujuan}
        {--dry-run : Simulasi tanpa menulis ke database}';

    protected $description = 'Migrasi master pelanggan (m_pelanggan) dari dump MySQL lama ke tabel customers tenant PostgreSQL.';

    public function handle(): int
    {
        $path = $this->argument('path');
        if (!is_file($path)) {
            $this->error("File tidak ditemukan: {$path}");
            return self::FAILURE;
        }

        $tenantId = (string) $this->option('tenant');
        $tenant = Tenant::find($tenantId);
        if (!$tenant) {
            $this->error("Tenant tidak ditemukan: {$tenantId}");
            return self::FAILURE;
        }

        $rows = $this->parseLegacyCustomers((string) file_get_contents($path));
        if (empty($rows)) {
            $this->error('Tidak ada data m_pelanggan yang dapat diparsing dari file SQL.');
            return self::FAILURE;
        }

        $this->info('Berhasil memparsing ' . count($rows) . ' baris m_pelanggan.');

        $branchId = (int) $this->option('branch');
        $dryRun = (bool) $this->option('dry-run');

        tenancy()->initialize($tenant);

        try {
            if (!DB::table('branches')->where('id', $branchId)->exists()) {
                $this->error("Branch ID {$branchId} tidak ditemukan di tenant {$tenantId}.");
                return self::FAILURE;
            }

            $existingIds = DB::table('customers')->pluck('id')->map(fn ($id) => (int) $id)->all();
            $existingLookup = array_flip($existingIds);
            $hasPointsCol = Schema::hasColumn('customers', 'poin_member');

            $inserted = 0;
            $updated = 0;
            $now = now();

            $apply = function () use ($rows, $branchId, $existingLookup, $hasPointsCol, $now, &$inserted, &$updated) {
                foreach ($rows as $row) {
                    $payload = [
                        'branch_id' => $branchId,
                        'name' => trim((string) $row['nama']),
                        'phone' => $row['no_hp'] !== null ? trim((string) $row['no_hp']) : null,
                        'address' => $row['alamat'] !== null ? trim((string) $row['alamat']) : null,
                        'customer_type' => $row['jenis_pelanggan'] ?: 'umum',
                        'is_active' => (bool) $row['aktif'],
                        'updated_at' => $now,
                    ];

                    if ($hasPointsCol) {
                        $payload['poin_member'] = 0;
                    }

                    if (isset($existingLookup[$row['id']])) {
                        DB::table('customers')->where('id', $row['id'])->update($payload);
                        $updated++;
                    } else {
                        $payload['id'] = $row['id'];
                        $payload['created_at'] = $now;
                        DB::table('customers')->insert($payload);
                        $inserted++;
                    }
                }

                if (DB::getDriverName() === 'pgsql') {
                    DB::statement("SELECT setval(pg_get_serial_sequence('customers', 'id'), COALESCE((SELECT MAX(id) FROM customers), 1), true)");
                }
            };

            if ($dryRun) {
                foreach ($rows as $row) {
                    isset($existingLookup[$row['id']]) ? $updated++ : $inserted++;
                }
                $this->warn("[DRY RUN] Akan insert {$inserted} pelanggan baru dan update {$updated} pelanggan yang ada (branch_id={$branchId}).");
                return self::SUCCESS;
            }

            DB::transaction($apply);

            $total = DB::table('customers')->count();
            $this->info("Selesai! Insert baru: {$inserted}, Update: {$updated}, Total customers sekarang: {$total}.");
            $this->info("Sequence customers.id disinkronkan ke MAX(id).");

            return self::SUCCESS;
        } finally {
            tenancy()->end();
        }
    }

    /**
     * Parse semua tuple VALUES dari INSERT INTO `m_pelanggan` ...;
     */
    private function parseLegacyCustomers(string $content): array
    {
        if (!preg_match_all('/INSERT INTO `m_pelanggan`\s*\([^)]+\)\s*VALUES\s*(.*?);/s', $content, $matches)) {
            return [];
        }

        $rows = [];
        foreach ($matches[1] as $valuesBlock) {
            $len = strlen($valuesBlock);
            $i = 0;

            while ($i < $len) {
                while ($i < $len && $valuesBlock[$i] !== '(') {
                    $i++;
                }
                if ($i >= $len) {
                    break;
                }
                $i++;

                $fields = [];
                while ($i < $len) {
                    while ($i < $len && ctype_space($valuesBlock[$i])) {
                        $i++;
                    }
                    if ($i < $len && $valuesBlock[$i] === "'") {
                        $i++;
                        $str = '';
                        while ($i < $len) {
                            if ($valuesBlock[$i] === '\\' && $i + 1 < $len) {
                                $next = $valuesBlock[$i + 1];
                                $str .= match ($next) {
                                    'n' => "\n",
                                    'r' => "\r",
                                    't' => "\t",
                                    default => $next,
                                };
                                $i += 2;
                            } elseif ($valuesBlock[$i] === "'" && $i + 1 < $len && $valuesBlock[$i + 1] === "'") {
                                $str .= "'";
                                $i += 2;
                            } elseif ($valuesBlock[$i] === "'") {
                                $i++;
                                break;
                            } else {
                                $str .= $valuesBlock[$i++];
                            }
                        }
                        $fields[] = $str;
                    } else {
                        $start = $i;
                        while ($i < $len && $valuesBlock[$i] !== ',' && $valuesBlock[$i] !== ')') {
                            $i++;
                        }
                        $tok = trim(substr($valuesBlock, $start, $i - $start));
                        $fields[] = strtoupper($tok) === 'NULL' ? null : $tok;
                    }

                    while ($i < $len && ctype_space($valuesBlock[$i])) {
                        $i++;
                    }
                    if ($i < $len && $valuesBlock[$i] === ',') {
                        $i++;
                        continue;
                    }
                    if ($i < $len && $valuesBlock[$i] === ')') {
                        $i++;
                        break;
                    }
                }

                if (count($fields) === 7) {
                    $rows[] = [
                        'id' => (int) $fields[0],
                        'nama' => $fields[1],
                        'alamat' => $fields[2],
                        'no_hp' => $fields[3],
                        'aktif' => (int) $fields[4],
                        'jenis_pelanggan' => $fields[5],
                    ];
                }
            }
        }

        return $rows;
    }
}
