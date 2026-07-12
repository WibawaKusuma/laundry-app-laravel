<?php

namespace App\Console\Commands;

use App\Enums\BenefitType;
use App\Enums\PaymentStatus;
use App\Enums\PromotionType;
use App\Enums\TransactionStatus;
use App\Models\AppliedPromotion;
use App\Models\AppSetting;
use App\Models\BillingSnapshot;
use App\Models\Customer;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\LaundryPackage;
use App\Models\MemberPointLedger;
use App\Models\PaymentMethod;
use App\Models\PromotionRule;
use App\Models\ServiceCategory;
use App\Models\ServiceType;
use App\Models\Transaction;
use App\Models\TransactionItem;
use App\Models\Unit;
use App\Models\User;
use DateTimeInterface;
use Illuminate\Console\Command;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Throwable;

class ImportLegacyLaundryData extends Command
{
    protected $signature = 'legacy:import-laundry-data
        {--legacy-connection= : Nama database connection yang berisi tabel lama}
        {--legacy-database= : Nama database lama di server MySQL yang sama dengan connection default}
        {--overwrite-user-passwords : Timpa password user Laravel yang sudah ada dengan hash dari legacy}';

    protected $description = 'Import data CodeIgniter lama ke schema Laravel baru secara idempotent.';

    /**
     * @var array<string, int>
     */
    private array $stats = [];

    private int $invalidPhones = 0;

    private int $zeroQtyItems = 0;

    private int $missingCompletedDates = 0;

    /**
     * @var array<int, string>
     */
    private array $legacyUsernames = [];

    public function handle(): int
    {
        try {
            $legacyConnectionName = $this->resolveLegacyConnectionName();
            $legacy = DB::connection($legacyConnectionName);
            $this->validateLegacyTables($legacyConnectionName);

            DB::transaction(function () use ($legacy): void {
                $config = $this->importConfig($legacy);
                $this->syncPromotionRulesFromLegacyConfig($config);
                $this->importServiceCategories($legacy);
                $this->importServiceTypes($legacy);
                $this->importUnits($legacy);
                $this->importPaymentMethods($legacy);
                $this->importUsers($legacy);
                $this->importCustomers($legacy);
                $this->importLaundryPackages($legacy);
                $this->importExpenses($legacy);
                $this->importTransactions($legacy);
                $this->importTransactionItems($legacy);
                $this->importBillingSnapshotsAndPromotions($legacy);
            });

            $this->printSummary();

            return self::SUCCESS;
        } catch (Throwable $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }
    }

    private function resolveLegacyConnectionName(): string
    {
        $connection = $this->option('legacy-connection');

        if (is_string($connection) && $connection !== '') {
            return $connection;
        }

        $database = $this->option('legacy-database');

        if (is_string($database) && $database !== '') {
            $default = DB::getDefaultConnection();
            $base = Config::get("database.connections.{$default}");

            if (! is_array($base)) {
                throw new \RuntimeException("Default database connection [{$default}] tidak valid.");
            }

            $base['database'] = $database;
            Config::set('database.connections.legacy_import_runtime', $base);
            DB::purge('legacy_import_runtime');

            return 'legacy_import_runtime';
        }

        if (Config::has('database.connections.legacy')) {
            return 'legacy';
        }

        throw new \RuntimeException('Isi --legacy-database atau --legacy-connection untuk membaca tabel lama.');
    }

    private function validateLegacyTables(string $connectionName): void
    {
        $requiredTables = [
            'config',
            'm_kategori',
            'm_metode_bayar',
            'm_paket_laundry',
            'm_pelanggan',
            'm_satuan',
            'm_tipe',
            'm_users',
            'pengeluaran',
            'transaksi',
            'transaksi_detail',
        ];

        foreach ($requiredTables as $table) {
            if (! Schema::connection($connectionName)->hasTable($table)) {
                throw new \RuntimeException("Tabel legacy [{$table}] tidak ditemukan.");
            }
        }
    }

    /**
     * @return Collection<string, string|null>
     */
    private function importConfig(ConnectionInterface $legacy): Collection
    {
        $rows = $legacy->table('config')->orderBy('id')->get();

        foreach ($rows as $row) {
            $key = (string) $row->config_key;

            AppSetting::query()->updateOrCreate(
                ['key' => $key],
                [
                    'group' => Str::startsWith($key, 'company_') ? 'company' : 'legacy_promo',
                    'value' => $row->config_value,
                    'type' => $this->settingType($key),
                    'is_public' => Str::startsWith($key, 'company_'),
                ],
            );
        }

        $this->stats['settings'] = $rows->count();

        return $rows->pluck('config_value', 'config_key');
    }

    /**
     * @param  Collection<string, string|null>  $config
     */
    private function syncPromotionRulesFromLegacyConfig(Collection $config): void
    {
        PromotionRule::query()->updateOrCreate(
            ['type' => PromotionType::Opening],
            [
                'name' => 'Promo Opening',
                'label' => $config->get('promo_opening_label', 'Promo Opening Gratis Cuci 3 Kg'),
                'is_active' => $this->legacyBool($config->get('promo_opening_aktif')),
                'priority' => 20,
                'min_qty' => 0,
                'free_qty' => $this->decimal($config->get('promo_opening_gratis_qty', 3)),
                'unit_code' => 'kg',
                'conditions' => [
                    'service_type_slugs' => ['cuci-komplit'],
                    'unit_codes' => ['kg'],
                ],
            ],
        );

        PromotionRule::query()->updateOrCreate(
            ['type' => PromotionType::DailyLaundry],
            [
                'name' => 'Promo Daily Laundry',
                'label' => $config->get('promo_daily_label', 'Promo Daily Minimal 7 Kg Gratis 1 Kg'),
                'is_active' => $this->legacyBool($config->get('promo_daily_aktif')),
                'priority' => 30,
                'min_qty' => $this->decimal($config->get('promo_daily_min_kg', 7)),
                'free_qty' => $this->decimal($config->get('promo_daily_gratis_qty', 1)),
                'unit_code' => 'kg',
                'conditions' => [
                    'service_type_slugs' => ['cuci-komplit'],
                    'unit_codes' => ['kg'],
                    'multiples' => true,
                ],
            ],
        );

        PromotionRule::query()->updateOrCreate(
            ['type' => PromotionType::Shoes],
            [
                'name' => 'Promo Sepatu',
                'label' => $config->get('promo_sepatu_label', 'Promo Sepatu 5 Pasang Gratis 1 Pasang'),
                'is_active' => $this->legacyBool($config->get('promo_sepatu_aktif')),
                'priority' => 40,
                'min_qty' => $this->decimal($config->get('promo_sepatu_min_pasang', 5)),
                'free_qty' => $this->decimal($config->get('promo_sepatu_gratis_qty', 1)),
                'unit_code' => 'pasang',
                'conditions' => [
                    'category_slugs' => ['satuan-khusus'],
                    'unit_codes' => ['pasang'],
                    'package_name_contains' => ['sepatu'],
                    'multiples' => true,
                    'discount_strategy' => 'cheapest_eligible',
                ],
            ],
        );
    }

    private function importServiceCategories(ConnectionInterface $legacy): void
    {
        $rows = $legacy->table('m_kategori')->orderBy('id_kategori')->get();

        foreach ($rows as $index => $row) {
            $name = $this->cleanName($row->nama_kategori, 'Kategori '.$row->id_kategori);

            ServiceCategory::query()->updateOrCreate(
                ['legacy_id' => (int) $row->id_kategori],
                [
                    'name' => $name,
                    'slug' => Str::slug($name),
                    'is_active' => true,
                    'sort_order' => $index + 1,
                ],
            );
        }

        $this->stats['service_categories'] = $rows->count();
    }

    private function importServiceTypes(ConnectionInterface $legacy): void
    {
        $rows = $legacy->table('m_tipe')->orderBy('id_tipe')->get();

        foreach ($rows as $index => $row) {
            $name = $this->cleanName($row->nama_tipe, 'Tipe '.$row->id_tipe);

            ServiceType::query()->updateOrCreate(
                ['legacy_id' => (int) $row->id_tipe],
                [
                    'name' => $name,
                    'slug' => Str::slug($name),
                    'is_active' => true,
                    'sort_order' => $index + 1,
                ],
            );
        }

        $this->stats['service_types'] = $rows->count();
    }

    private function importUnits(ConnectionInterface $legacy): void
    {
        $rows = $legacy->table('m_satuan')->orderBy('id_satuan')->get();

        foreach ($rows as $index => $row) {
            $name = $this->cleanName($row->nama_satuan, 'unit-'.$row->id_satuan);
            $code = Str::slug($name);

            Unit::query()->updateOrCreate(
                ['legacy_id' => (int) $row->id_satuan],
                [
                    'name' => $name,
                    'code' => $code,
                    'decimal_places' => in_array($code, ['kg', 'meter'], true) ? 3 : 0,
                    'is_active' => true,
                    'sort_order' => $index + 1,
                ],
            );
        }

        $this->stats['units'] = $rows->count();
    }

    private function importPaymentMethods(ConnectionInterface $legacy): void
    {
        $rows = $legacy->table('m_metode_bayar')->orderBy('id')->get();

        foreach ($rows as $index => $row) {
            $name = $this->cleanName($row->nama, 'Metode Bayar '.$row->id);

            PaymentMethod::query()->updateOrCreate(
                ['legacy_id' => (int) $row->id],
                [
                    'name' => $name,
                    'code' => Str::slug($name),
                    'is_active' => (bool) $row->is_active,
                    'sort_order' => $index + 1,
                ],
            );
        }

        $this->stats['payment_methods'] = $rows->count();
    }

    private function importUsers(ConnectionInterface $legacy): void
    {
        $rows = $legacy->table('m_users')->orderBy('id')->get();
        $overwritePasswords = (bool) $this->option('overwrite-user-passwords');

        foreach ($rows as $row) {
            $username = (string) $row->username;
            $this->legacyUsernames[(int) $row->id] = $username;
            $user = User::query()->where('username', $username)->first();
            $payload = [
                'name' => $this->cleanName($row->name, $username),
                'username' => $username,
                'email' => $user?->email,
                'role' => $this->mapUserRole($row->role),
                'is_active' => true,
            ];

            if (! $user || $overwritePasswords) {
                $payload['password'] = (string) $row->password;
            }

            User::query()->updateOrCreate(['username' => $username], $payload);
        }

        $this->stats['users'] = $rows->count();
    }

    private function importCustomers(ConnectionInterface $legacy): void
    {
        $rows = $legacy->table('m_pelanggan')->orderBy('id')->get();

        foreach ($rows as $row) {
            $name = $this->cleanName($row->nama, 'Pelanggan '.$row->id);
            $normalizedPhone = $this->normalizePhone($row->no_hp);
            $points = max(0, (int) $row->poin_member);

            $customer = Customer::query()->updateOrCreate(
                ['legacy_id' => (int) $row->id],
                [
                    'name' => $name,
                    'normalized_name' => Str::lower($name),
                    'phone' => $this->nullableString($row->no_hp),
                    'normalized_phone' => $normalizedPhone,
                    'address' => $this->nullableString($row->alamat),
                    'points_balance' => $points,
                    'is_active' => (bool) $row->aktif,
                ],
            );

            MemberPointLedger::query()
                ->where('customer_id', $customer->id)
                ->whereNull('transaction_id')
                ->where('reason', 'legacy_balance_adjustment')
                ->delete();

            if ($points > 0) {
                MemberPointLedger::query()->create([
                    'customer_id' => $customer->id,
                    'points_delta' => $points,
                    'balance_after' => $points,
                    'reason' => 'legacy_balance_adjustment',
                    'notes' => 'Saldo poin awal dari aplikasi lama.',
                ]);
            }
        }

        $this->stats['customers'] = $rows->count();
    }

    private function importLaundryPackages(ConnectionInterface $legacy): void
    {
        $rows = $legacy->table('m_paket_laundry')->orderBy('id_paket_laundry')->get();

        $categories = ServiceCategory::query()->whereNotNull('legacy_id')->get()->keyBy('legacy_id');
        $types = ServiceType::query()->whereNotNull('legacy_id')->get()->keyBy('legacy_id');
        $units = Unit::query()->whereNotNull('legacy_id')->get()->keyBy('legacy_id');

        foreach ($rows as $row) {
            $category = $categories->get((int) $row->id_kategori);
            $type = $types->get((int) $row->id_tipe);
            $unit = $units->get((int) $row->id_satuan);
            $name = $this->cleanName($row->nama_paket, 'Paket '.$row->id_paket_laundry);
            $lowerName = Str::lower($name);
            $unitCode = $unit?->code;
            $typeSlug = $type?->slug;

            LaundryPackage::query()->updateOrCreate(
                ['legacy_id' => (int) $row->id_paket_laundry],
                [
                    'service_category_id' => $category?->id,
                    'service_type_id' => $type?->id,
                    'unit_id' => $unit?->id,
                    'name' => $name,
                    'price' => max(0, (int) $row->harga),
                    'duration_minutes' => max(0, (int) $row->durasi_jam) * 60,
                    'is_reward_eligible' => $unitCode === 'kg' && $typeSlug === 'cuci-komplit' && ! Str::contains($lowerName, 'express'),
                    'is_daily_promo_eligible' => $unitCode === 'kg' && $typeSlug === 'cuci-komplit',
                    'is_shoes_promo_eligible' => $unitCode === 'pasang' && Str::contains($lowerName, 'sepatu'),
                    'is_active' => true,
                ],
            );
        }

        $this->stats['laundry_packages'] = $rows->count();
    }

    private function importExpenses(ConnectionInterface $legacy): void
    {
        $rows = $legacy->table('pengeluaran')->orderBy('id')->get();

        foreach ($rows as $row) {
            Expense::query()->updateOrCreate(
                ['legacy_id' => (int) $row->id],
                [
                    'expense_category_id' => $this->expenseCategoryId($row->keterangan),
                    'user_id' => $this->userIdByLegacyId($row->id_user),
                    'expense_date' => $this->dateOnly($row->tgl_pengeluaran),
                    'description' => $this->cleanName($row->keterangan, 'Pengeluaran '.$row->id),
                    'amount' => max(0, (int) $row->nominal),
                    'notes' => $this->nullableString($row->catatan),
                ],
            );
        }

        $this->stats['expenses'] = $rows->count();
    }

    private function importTransactions(ConnectionInterface $legacy): void
    {
        $rows = $legacy->table('transaksi')->orderBy('id')->get();

        foreach ($rows as $row) {
            $receivedAt = $this->dateTime($row->tgl_masuk) ?? now();
            $completedAt = $this->dateTime($row->tgl_selesai);
            $status = $this->mapTransactionStatus($row->status, $row->batal_at);

            if ($completedAt === null && $status === TransactionStatus::Diambil) {
                $completedAt = $this->dateTime($row->tgl_diambil)
                    ?? $this->dateTime($row->tgl_bayar)
                    ?? $receivedAt;
                $this->missingCompletedDates++;
            }

            Transaction::query()->updateOrCreate(
                ['legacy_id' => (int) $row->id],
                [
                    'invoice_code' => (string) $row->kode_invoice,
                    'customer_id' => $this->customerIdByLegacyId($row->id_pelanggan),
                    'user_id' => $this->userIdByLegacyId($row->id_user),
                    'payment_method_id' => $this->paymentMethodIdByLegacyId($row->id_metode_bayar),
                    'status' => $status,
                    'payment_status' => $this->mapPaymentStatus($row->dibayar),
                    'received_at' => $receivedAt,
                    'deadline_at' => $this->dateTime($row->batas_waktu),
                    'completed_at' => $completedAt,
                    'paid_at' => $this->dateTime($row->tgl_bayar),
                    'picked_up_at' => $this->dateTime($row->tgl_diambil),
                    'cancelled_by' => $this->userIdByLegacyId($row->batal_by),
                    'cancelled_at' => $this->dateTime($row->batal_at),
                    'cancel_reason' => $this->nullableString($row->alasan_batal),
                    'points_awarded_at' => $this->dateTime($row->poin_diberikan_pada),
                ],
            );
        }

        $this->stats['transactions'] = $rows->count();
    }

    private function importTransactionItems(ConnectionInterface $legacy): void
    {
        $rows = $legacy->table('transaksi_detail')->orderBy('id')->get();

        $transactions = Transaction::query()->whereNotNull('legacy_id')->get()->keyBy('legacy_id');
        $packages = LaundryPackage::query()
            ->with(['category', 'serviceType', 'unit'])
            ->whereNotNull('legacy_id')
            ->get()
            ->keyBy('legacy_id');

        foreach ($rows as $row) {
            $transaction = $transactions->get((int) $row->id_transaksi);

            if (! $transaction) {
                continue;
            }

            $package = $packages->get((int) $row->id_paket);
            $metadata = $this->metadata($row->keterangan);
            $qty = $this->decimal($row->qty);

            if ((float) $qty <= 0) {
                $this->zeroQtyItems++;
            }

            TransactionItem::query()->updateOrCreate(
                ['legacy_id' => (int) $row->id],
                [
                    'transaction_id' => $transaction->id,
                    'laundry_package_id' => $package?->id,
                    'cancelled_by' => $this->userIdByLegacyId($row->batal_by),
                    'package_name' => $package?->name ?? 'Paket Legacy '.$row->id_paket,
                    'service_category_name' => $package?->category?->name,
                    'service_type_name' => $package?->serviceType?->name,
                    'unit_name' => $package?->unit?->name,
                    'unit_code' => $package?->unit?->code,
                    'qty' => $qty,
                    'unit_price' => max(0, (int) $row->harga),
                    'subtotal' => max(0, (int) round(((float) $row->qty) * ((int) $row->harga))),
                    'metadata' => $metadata,
                    'customer_notes' => $this->nullableString($metadata['customer_notes'] ?? null),
                    'is_cancelled' => (bool) $row->batal,
                    'cancelled_at' => $this->dateTime($row->batal_at),
                    'cancel_reason' => $this->nullableString($row->alasan_batal),
                ],
            );
        }

        $this->stats['transaction_items'] = $rows->count();
    }

    private function importBillingSnapshotsAndPromotions(ConnectionInterface $legacy): void
    {
        $rows = $legacy->table('transaksi')->orderBy('id')->get();
        $transactions = Transaction::query()->whereNotNull('legacy_id')->get()->keyBy('legacy_id');

        foreach ($rows as $row) {
            $transaction = $transactions->get((int) $row->id);

            if (! $transaction) {
                continue;
            }

            BillingSnapshot::query()->updateOrCreate(
                ['transaction_id' => $transaction->id],
                [
                    'subtotal_normal' => max(0, (int) $row->subtotal_normal),
                    'discount_total' => max(0, (int) $row->diskon_total),
                    'grand_total' => max(0, (int) $row->total_akhir),
                    'benefit_type' => $this->mapBenefitType($row->benefit_tipe),
                    'benefit_description' => $this->nullableString($row->benefit_keterangan),
                    'rule_snapshot' => $this->legacyRuleSnapshot($row),
                    'snapshotted_at' => $this->dateTime($row->snapshot_tagihan_at)
                        ?? $this->dateTime($row->tgl_diambil)
                        ?? $this->dateTime($row->tgl_masuk)
                        ?? now(),
                ],
            );

            AppliedPromotion::query()->where('transaction_id', $transaction->id)->delete();
            $this->createAppliedPromotions($transaction, $row);
        }

        $this->stats['billing_snapshots'] = $rows->count();
    }

    private function createAppliedPromotions(Transaction $transaction, object $row): void
    {
        if ((bool) $row->reward_member_dipakai || (int) $row->reward_potongan > 0) {
            AppliedPromotion::query()->create([
                'transaction_id' => $transaction->id,
                'type' => PromotionType::RewardMember,
                'label' => 'Reward Member',
                'eligible_qty' => $this->decimal($row->reward_gratis_qty),
                'free_qty' => $this->decimal($row->reward_gratis_qty),
                'unit_code' => 'kg',
                'discount_amount' => max(0, (int) $row->reward_potongan),
                'rule_snapshot' => $this->legacyRuleSnapshot($row),
                'calculation_detail' => [
                    'legacy_transaction_id' => (int) $row->id,
                    'legacy_benefit_type' => $row->benefit_tipe,
                ],
            ]);
        }

        $promotionType = $this->mapPromotionType($row->aturan_promo_tipe ?? $row->benefit_tipe);
        $hasPromoDiscount = (bool) $row->promo_gratis_dipakai || (int) $row->promo_gratis_potongan > 0;

        if ($promotionType && $hasPromoDiscount) {
            AppliedPromotion::query()->create([
                'transaction_id' => $transaction->id,
                'type' => $promotionType,
                'label' => $this->shortLabel($row->aturan_promo_label ?: $row->benefit_keterangan ?: 'Promo Legacy'),
                'eligible_qty' => $this->decimal($row->aturan_promo_min_qty),
                'free_qty' => $this->decimal($row->promo_gratis_qty ?: $row->aturan_promo_gratis_qty),
                'unit_code' => $row->aturan_promo_unit,
                'discount_amount' => max(0, (int) $row->promo_gratis_potongan),
                'rule_snapshot' => $this->legacyRuleSnapshot($row),
                'calculation_detail' => [
                    'legacy_transaction_id' => (int) $row->id,
                    'legacy_promo_description' => $row->promo_gratis_keterangan,
                ],
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function legacyRuleSnapshot(object $row): array
    {
        return [
            'legacy_transaction_id' => (int) $row->id,
            'reward_member_dipakai' => (bool) $row->reward_member_dipakai,
            'reward_gratis_qty' => (float) $row->reward_gratis_qty,
            'reward_potongan' => (int) $row->reward_potongan,
            'promo_gratis_dipakai' => (bool) $row->promo_gratis_dipakai,
            'promo_gratis_qty' => (float) $row->promo_gratis_qty,
            'promo_gratis_potongan' => (int) $row->promo_gratis_potongan,
            'promo_gratis_keterangan' => $row->promo_gratis_keterangan,
            'aturan_promo_tipe' => $row->aturan_promo_tipe,
            'aturan_promo_min_qty' => (float) $row->aturan_promo_min_qty,
            'aturan_promo_gratis_qty' => (float) $row->aturan_promo_gratis_qty,
            'aturan_promo_unit' => $row->aturan_promo_unit,
            'aturan_promo_label' => $row->aturan_promo_label,
            'benefit_tipe' => $row->benefit_tipe,
            'benefit_keterangan' => $row->benefit_keterangan,
        ];
    }

    private function printSummary(): void
    {
        $this->newLine();
        $this->info('Import data legacy selesai.');

        foreach ($this->stats as $label => $count) {
            $this->line("- {$label}: {$count}");
        }

        $this->newLine();
        $this->line('Catatan data:');
        $this->line("- nomor HP invalid/placeholder: {$this->invalidPhones}");
        $this->line("- detail qty <= 0: {$this->zeroQtyItems}");
        $this->line("- Diambil tanpa tgl_selesai yang diisi fallback: {$this->missingCompletedDates}");

        $this->newLine();
        $this->line('Validasi snapshot saat ini:');
        $totals = $this->snapshotTotals();
        $this->line('- total non-batal: '.$this->money($totals['clean_total']));
        $this->line('- total paid: '.$this->money($totals['paid_total']));
        $this->line('- total unpaid: '.$this->money($totals['unpaid_total']));
        $this->line('- total expenses: '.$this->money($totals['expenses_total']));
        $this->line('- total discount: '.$this->money($totals['discount_total']));
        $this->line('- reward discount: '.$this->money($totals['reward_discount']));
        $this->line('- promo discount: '.$this->money($totals['promo_discount']));
    }

    /**
     * @return array<string, int>
     */
    private function snapshotTotals(): array
    {
        $activeTransactions = Transaction::query()
            ->where('status', '!=', TransactionStatus::Dibatalkan->value)
            ->pluck('id');

        $paidTransactions = Transaction::query()
            ->where('status', '!=', TransactionStatus::Dibatalkan->value)
            ->where('payment_status', PaymentStatus::SudahDibayar->value)
            ->pluck('id');

        $unpaidTransactions = Transaction::query()
            ->where('status', '!=', TransactionStatus::Dibatalkan->value)
            ->where('payment_status', PaymentStatus::BelumDibayar->value)
            ->pluck('id');

        return [
            'clean_total' => (int) BillingSnapshot::query()->whereIn('transaction_id', $activeTransactions)->sum('grand_total'),
            'paid_total' => (int) BillingSnapshot::query()->whereIn('transaction_id', $paidTransactions)->sum('grand_total'),
            'unpaid_total' => (int) BillingSnapshot::query()->whereIn('transaction_id', $unpaidTransactions)->sum('grand_total'),
            'expenses_total' => (int) Expense::query()->sum('amount'),
            'discount_total' => (int) BillingSnapshot::query()->whereIn('transaction_id', $activeTransactions)->sum('discount_total'),
            'reward_discount' => (int) AppliedPromotion::query()->where('type', PromotionType::RewardMember->value)->sum('discount_amount'),
            'promo_discount' => (int) AppliedPromotion::query()->whereIn('type', [
                PromotionType::Opening->value,
                PromotionType::DailyLaundry->value,
                PromotionType::Shoes->value,
            ])->sum('discount_amount'),
        ];
    }

    private function customerIdByLegacyId(mixed $legacyId): ?int
    {
        return $legacyId ? Customer::query()->where('legacy_id', (int) $legacyId)->value('id') : null;
    }

    private function userIdByLegacyId(mixed $legacyId): ?int
    {
        if (! $legacyId) {
            return null;
        }

        $username = $this->legacyUsernames[(int) $legacyId] ?? null;

        return $username ? User::query()->where('username', $username)->value('id') : null;
    }

    private function paymentMethodIdByLegacyId(mixed $legacyId): ?int
    {
        return $legacyId ? PaymentMethod::query()->where('legacy_id', (int) $legacyId)->value('id') : null;
    }

    private function expenseCategoryId(mixed $description): int
    {
        $text = Str::lower((string) $description);
        $category = match (true) {
            Str::contains($text, ['gaji', 'bonus']) => 'Gaji',
            Str::contains($text, ['listrik', 'air', 'internet', 'wifi', 'pulsa']) => 'Utilitas',
            Str::contains($text, ['sabun', 'pewangi', 'plastik', 'hanger', 'nota', 'atk']) => 'Perlengkapan',
            Str::contains($text, ['service', 'servis', 'mesin', 'perbaikan']) => 'Maintenance',
            Str::contains($text, ['operasional', 'bensin', 'transport']) => 'Operasional',
            default => 'Lainnya',
        };

        return ExpenseCategory::query()->firstOrCreate(
            ['slug' => Str::slug($category)],
            ['name' => $category, 'is_active' => true],
        )->id;
    }

    private function normalizePhone(mixed $phone): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone) ?: '';

        if ($digits === '' || strlen($digits) < 9 || preg_match('/^(\d)\1+$/', $digits)) {
            $this->invalidPhones++;

            return null;
        }

        if (Str::startsWith($digits, '62')) {
            return '0'.substr($digits, 2);
        }

        if (Str::startsWith($digits, '8')) {
            return '0'.$digits;
        }

        if (Str::startsWith($digits, '0')) {
            return $digits;
        }

        $this->invalidPhones++;

        return null;
    }

    /**
     * @return array<string, mixed>
     */
    private function metadata(mixed $value): array
    {
        if (! is_string($value) || trim($value) === '') {
            return [];
        }

        $decoded = json_decode($value, true);

        if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
            return $decoded;
        }

        return ['legacy_raw_keterangan' => $value];
    }

    private function mapTransactionStatus(mixed $status, mixed $cancelledAt): TransactionStatus
    {
        if ($cancelledAt) {
            return TransactionStatus::Dibatalkan;
        }

        return match (Str::lower((string) $status)) {
            'proses' => TransactionStatus::Proses,
            'selesai' => TransactionStatus::Selesai,
            'diambil' => TransactionStatus::Diambil,
            'dibatalkan', 'batal' => TransactionStatus::Dibatalkan,
            default => TransactionStatus::Baru,
        };
    }

    private function mapPaymentStatus(mixed $status): PaymentStatus
    {
        return Str::lower((string) $status) === 'sudah dibayar'
            ? PaymentStatus::SudahDibayar
            : PaymentStatus::BelumDibayar;
    }

    private function mapBenefitType(mixed $type): ?BenefitType
    {
        return match ((string) $type) {
            'reward_member' => BenefitType::RewardMember,
            'promo_opening' => BenefitType::PromoOpening,
            'promo_daily' => BenefitType::PromoDaily,
            'promo_sepatu' => BenefitType::PromoSepatu,
            'multiple_promos' => BenefitType::MultiplePromos,
            default => null,
        };
    }

    private function mapPromotionType(mixed $type): ?PromotionType
    {
        return match ((string) $type) {
            'reward_member' => PromotionType::RewardMember,
            'promo_opening' => PromotionType::Opening,
            'promo_daily' => PromotionType::DailyLaundry,
            'daily_laundry' => PromotionType::DailyLaundry,
            'promo_sepatu' => PromotionType::Shoes,
            'shoes' => PromotionType::Shoes,
            default => null,
        };
    }

    private function mapUserRole(mixed $role): string
    {
        return Str::lower((string) $role) === 'admin' ? 'admin' : 'kasir';
    }

    private function cleanName(mixed $value, string $fallback): string
    {
        $name = trim((string) $value);

        return $name !== '' ? $name : $fallback;
    }

    private function nullableString(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $string = trim((string) $value);

        return $string === '' ? null : $string;
    }

    private function shortLabel(mixed $value): string
    {
        return Str::limit($this->cleanName($value, 'Promo Legacy'), 250, '');
    }

    private function dateTime(mixed $value): ?Carbon
    {
        if ($value === null || $value === '' || $value === '0000-00-00 00:00:00') {
            return null;
        }

        if ($value instanceof DateTimeInterface) {
            return Carbon::instance($value);
        }

        return Carbon::parse((string) $value, config('app.timezone'));
    }

    private function dateOnly(mixed $value): Carbon
    {
        return ($this->dateTime($value) ?? now())->startOfDay();
    }

    private function decimal(mixed $value): string
    {
        return number_format((float) ($value ?? 0), 3, '.', '');
    }

    private function legacyBool(mixed $value): bool
    {
        return in_array((string) $value, ['1', 'true', 'yes', 'on'], true);
    }

    private function settingType(string $key): string
    {
        if (Str::endsWith($key, '_aktif')) {
            return 'boolean';
        }

        if (Str::contains($key, ['_qty', '_kg', '_pasang'])) {
            return 'decimal';
        }

        return 'string';
    }

    private function money(int $value): string
    {
        return 'Rp '.number_format($value, 0, ',', '.');
    }
}
