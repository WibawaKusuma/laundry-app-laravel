<?php

namespace App\Actions\Tenant;

use App\Models\PaymentMethod;
use App\Services\BenefitCalculatorService;
use App\Services\BranchContextService;
use App\Services\CashShiftService;
use DomainException;
use Illuminate\Support\Facades\DB;

class CreateTransactionAction
{
    public function __construct(
        protected BenefitCalculatorService $calculator
    ) {}

    public function execute(array $data, mixed $cashierOrUser = null): array
    {
        $currentUser = is_object($cashierOrUser)
            ? $cashierOrUser
            : (is_numeric($cashierOrUser) ? DB::table('users')->where('id', (int) $cashierOrUser)->first() : null);

        $requestedBranchId = !empty($data['branch_id']) ? (int) $data['branch_id'] : null;
        $branchId = BranchContextService::resolveBranchId(
            $currentUser instanceof \App\Models\User ? $currentUser : null,
            $requestedBranchId
        );

        app(CashShiftService::class)->ensureActiveShiftIfRequired($branchId);

        $cashierId = $currentUser?->id
            ?? DB::table('users')->where('branch_id', $branchId)->orderBy('id')->value('id')
            ?? DB::table('users')->orderBy('id')->value('id');

        $itemsInput = $data['items'] ?? [];
        if (empty($itemsInput)) {
            throw new DomainException('Keranjang belanja tidak boleh kosong!');
        }

        // 1. Fetch Packages and enrich items with Snapshots
        $packageIds = array_column($itemsInput, 'package_id');
        $packages = DB::table('packages')
            ->leftJoin('units', 'packages.unit_id', '=', 'units.id')
            ->leftJoin('categories', 'packages.category_id', '=', 'categories.id')
            ->leftJoin('service_types', 'packages.service_type_id', '=', 'service_types.id')
            ->whereIn('packages.id', $packageIds)
            ->select('packages.*', 'units.name as unit_name', 'categories.name as category_name', 'service_types.name as service_type_name')
            ->get()
            ->keyBy('id');

        $enrichedItems = [];
        $totalPieces = 0;
        foreach ($itemsInput as $input) {
            $pkgId = $input['package_id'];
            if (!$packages->has($pkgId)) {
                throw new DomainException("Layanan dengan ID {$pkgId} tidak ditemukan!");
            }
            $pkg = $packages->get($pkgId);
            $qty = (float) ($input['qty'] ?? 1);
            if ($qty <= 0) {
                throw new DomainException("Kuantiti untuk {$pkg->name} harus lebih dari 0!");
            }

            $pcs = (int) ($input['piece_count'] ?? 0);
            $totalPieces += $pcs;

            $enrichedItems[] = [
                'package_id' => $pkg->id,
                'category_id' => (int) $pkg->category_id,
                'service_type_id' => (int) ($pkg->service_type_id ?? 0),
                'name' => $pkg->name,
                'category_name' => $pkg->category_name,
                'service_type_name' => $pkg->service_type_name,
                'duration_hours' => (int) ($pkg->duration_hours ?? 0),
                'unit_name' => $pkg->unit_name ?? 'Item',
                'price' => (float) $pkg->price,
                'qty' => $qty,
                'piece_count' => $pcs,
                'customer_notes' => $input['notes'] ?? null,
            ];
        }

        // 2. Benefit Calculation (guest/umum placeholder + active branch promo event)
        $benefitResult = $this->calculator->calculate($enrichedItems, (object) ['customer_type' => 'umum'], false, null, $branchId);

        $this->ensureTotalMatchesCashier($data, (float) $benefitResult['grand_total'], $branchId);

        // 4. Payment Preparation
        $rawPaymentStatus = strtolower($data['payment_status'] ?? 'lunas');
        $grandTotal = (float) $benefitResult['grand_total'];
        $amountTendered = (float) ($data['amount_paid'] ?? 0);
        $paymentMethodId = !empty($data['payment_method_id'])
            ? (int) $data['payment_method_id']
            : (int) DB::table('payment_methods')->where('is_active', true)->orderBy('id')->value('id');

        $paymentMethod = DB::table('payment_methods')->where('id', $paymentMethodId)->first();
        $isCashMethod = PaymentMethod::isCashMethod($paymentMethodId);

        $paymentStatus = 'belum_lunas';
        $paidAmount = 0.0;
        $change = 0.0;
        $remainingBalance = $grandTotal;

        if ($grandTotal <= 0) {
            // Diskon menutup seluruh tagihan: tidak ada yang perlu dibayar, jadi langsung lunas.
            $paymentStatus = 'lunas';
            $change = max(0, $amountTendered);
            $remainingBalance = 0.0;
        } elseif ($rawPaymentStatus === 'lunas') {
            if ($isCashMethod && $amountTendered < $grandTotal) {
                throw new DomainException('Uang tunai yang diterima kurang dari total tagihan!');
            }
            $paymentStatus = 'lunas';
            $paidAmount = $grandTotal;
            $change = max(0, $amountTendered - $grandTotal);
            $remainingBalance = 0.0;
        } elseif ($rawPaymentStatus === 'dp') {
            if ($amountTendered <= 0) {
                throw new DomainException('Nominal uang muka (DP) harus lebih besar dari Rp 0!');
            }
            if ($amountTendered >= $grandTotal) {
                $paymentStatus = 'lunas';
                $paidAmount = $grandTotal;
                $change = max(0, $amountTendered - $grandTotal);
                $remainingBalance = 0.0;
            } else {
                $paymentStatus = 'dp';
                $paidAmount = $amountTendered;
                $change = 0.0;
                $remainingBalance = max(0, $grandTotal - $paidAmount);
            }
        }

        $perfumeName = !empty($data['perfume_name']) ? trim($data['perfume_name']) : null;
        $entryDate = now();

        $maxDurationHours = 0;
        foreach ($enrichedItems as $item) {
            $pkg = $packages->get($item['package_id']);
            $maxDurationHours = max($maxDurationHours, (int) ($pkg->duration_hours ?? 0));
        }

        $deadline = $maxDurationHours > 0
            ? (clone $entryDate)->addHours($maxDurationHours)
            : (clone $entryDate)->addDays((int) ($data['estimated_days'] ?? 2));

        $idempotencyKey = !empty($data['idempotency_key']) ? substr(trim((string) $data['idempotency_key']), 0, 64) : null;

        // 5. Atomic DB Insertion with PostgreSQL Advisory Lock
        return DB::transaction(function () use (
            $branchId,
            $cashierId,
            $entryDate,
            $deadline,
            $paymentStatus,
            $paymentMethodId,
            $benefitResult,
            $enrichedItems,
            $change,
            $paidAmount,
            $remainingBalance,
            $amountTendered,
            $totalPieces,
            $perfumeName,
            $idempotencyKey,
            $data
        ) {
            if ($idempotencyKey !== null) {
                $existing = DB::table('transactions')
                    ->where('idempotency_key', $idempotencyKey)
                    ->where('branch_id', $branchId)
                    ->first();

                if ($existing) {
                    $existing->customer_name = $existing->customer_name_snapshot ?? 'Pelanggan';
                    $existing->customer_phone = $existing->customer_phone_snapshot ?? '-';
                    $existingDetails = DB::table('transaction_details')
                        ->where('transaction_id', $existing->id)
                        ->select(
                            'transaction_details.*',
                            'transaction_details.package_name_snapshot as package_name',
                            'transaction_details.unit_name_snapshot as unit_name'
                        )
                        ->get()
                        ->toArray();

                    return [
                        'transaction' => $existing,
                        'details' => $existingDetails,
                        'benefit' => $benefitResult,
                        'change' => (float) $existing->change_amount,
                    ];
                }
            }

            // Resolve Customer atomically inside DB transaction to prevent duplicate race
            $customer = $this->resolveBranchCustomer($data, $branchId);
            $customerType = $customer->customer_type ?? 'umum';
            $branch = DB::table('branches')->where('id', $branchId)->first();
            $bCode = $branch ? strtoupper(substr(preg_replace('/[^a-zA-Z0-9]/', '', $branch->slug), 0, 3)) : 'BRN';
            $todayPrefix = "INV-{$bCode}-" . date('Ymd');

            // PostgreSQL transaction-level advisory lock prevents race condition on first invoice of the day
            $lockKey = crc32($todayPrefix) & 0x7fffffff;
            DB::statement('SELECT pg_advisory_xact_lock(?)', [$lockKey]);

            $latestTrx = DB::table('transactions')
                ->where('invoice_code', 'LIKE', "{$todayPrefix}-%")
                ->orderBy('id', 'desc')
                ->first();

            $seq = 1;
            if ($latestTrx && preg_match('/-(\d{4})$/', $latestTrx->invoice_code, $matches)) {
                $seq = ((int) $matches[1]) + 1;
            }
            $invoiceCode = sprintf('%s-%04d', $todayPrefix, $seq);

            // Insert Transaction Header with Immutable Snapshots
            $trxId = DB::table('transactions')->insertGetId([
                'branch_id' => $branchId,
                'invoice_code' => $invoiceCode,
                'idempotency_key' => $idempotencyKey,
                'customer_id' => $customer->id,
                'customer_type' => $customerType,
                'customer_name_snapshot' => $customer->name,
                'customer_phone_snapshot' => $customer->phone,
                'entry_date' => $entryDate,
                'deadline' => $deadline,
                'payment_date' => $paymentStatus === 'lunas' ? $entryDate : null,
                'payment_status' => $paymentStatus,
                'status' => 'antrian',
                'rack_location' => null,
                'total_pieces' => $totalPieces,
                'perfume_name' => $perfumeName,
                'payment_method_id' => $paidAmount > 0 ? $paymentMethodId : null,
                'cashier_id' => $cashierId,
                'subtotal_normal' => $benefitResult['subtotal_normal'],
                'discount_total' => $benefitResult['discount_total'],
                'promo_id' => $benefitResult['promo_id'] ?? null,
                'promo_name_snapshot' => $benefitResult['promo_label'] ?? $benefitResult['benefit_description'] ?? null,
                'grand_total' => $benefitResult['grand_total'],
                'paid_amount' => $paidAmount,
                'change_amount' => $change,
                'remaining_balance' => $remainingBalance,
                'created_at' => $entryDate,
                'updated_at' => $entryDate,
            ]);

            $itemAllocations = $benefitResult['item_allocations'] ?? [];
            $remainingDiscount = round((float) ($benefitResult['discount_total'] ?? 0), 2);
            $subtotalNormal = (float) ($benefitResult['subtotal_normal'] ?? 0);
            $itemCount = count($enrichedItems);

            foreach ($enrichedItems as $index => $item) {
                $grossSubtotal = round((float) $item['qty'] * (float) $item['price'], 2);
                if (array_key_exists($index, $itemAllocations)) {
                    $itemDiscount = (float) $itemAllocations[$index];
                } else {
                    $itemDiscount = 0.0;
                    if ($remainingDiscount > 0 && $subtotalNormal > 0) {
                        if ($index === $itemCount - 1) {
                            $itemDiscount = min($grossSubtotal, $remainingDiscount);
                        } else {
                            $itemDiscount = min($grossSubtotal, round(($grossSubtotal / $subtotalNormal) * (float) $benefitResult['discount_total'], 2));
                            $remainingDiscount = round($remainingDiscount - $itemDiscount, 2);
                        }
                    }
                }

                $lineTotal = max(0.0, round($grossSubtotal - $itemDiscount, 2));

                DB::table('transaction_details')->insert([
                    'transaction_id' => $trxId,
                    'package_id' => $item['package_id'],
                    'package_name_snapshot' => $item['name'],
                    'category_name_snapshot' => $item['category_name'] ?? 'Lainnya',
                    'service_type_name_snapshot' => $item['service_type_name'] ?? null,
                    'duration_hours_snapshot' => $item['duration_hours'] ?? null,
                    'unit_name_snapshot' => $item['unit_name'],
                    'qty' => $item['qty'],
                    'price' => $item['price'],
                    'discount_amount' => $itemDiscount,
                    'subtotal' => $grossSubtotal,
                    'line_total' => $lineTotal,
                    'piece_count' => $item['piece_count'],
                    'customer_notes' => $item['customer_notes'],
                    'is_cancelled' => false,
                    'created_at' => $entryDate,
                    'updated_at' => $entryDate,
                ]);
            }

            // Record Initial Payment Log if payment made at POS (Lunas or DP)
            if ($paidAmount > 0) {
                $activeShift = DB::table('cash_shifts')
                    ->where('branch_id', $branchId)
                    ->where('status', 'open')
                    ->orderByRaw('CASE WHEN user_id = ? THEN 0 ELSE 1 END', [$cashierId])
                    ->first();

                $pmSnapshot = DB::table('payment_methods')->where('id', $paymentMethodId)->value('name') ?? 'Tunai';

                DB::table('transaction_payments')->insert([
                    'transaction_id' => $trxId,
                    'branch_id' => $branchId,
                    'cash_shift_id' => $activeShift?->id,
                    'cashier_id' => $cashierId,
                    'payment_type' => $paymentStatus === 'lunas' ? 'lunas_awal' : 'dp',
                    'amount' => $paidAmount,
                    'tendered' => $amountTendered,
                    'change_due' => $change,
                    'payment_method_id' => $paymentMethodId,
                    'payment_method_name_snapshot' => $pmSnapshot,
                    'reference_number' => $data['reference_number'] ?? null,
                    'notes' => $data['payment_notes'] ?? null,
                    'is_void' => false,
                    'paid_at' => $entryDate,
                    'created_at' => $entryDate,
                    'updated_at' => $entryDate,
                ]);
            }

            DB::table('order_status_logs')->insert([
                'transaction_id' => $trxId,
                'from_status' => null,
                'to_status' => 'antrian',
                'rack_location' => null,
                'notes' => 'Nota baru dibuat di kasir',
                'user_id' => $cashierId,
                'created_at' => $entryDate,
            ]);

            $createdTrx = DB::table('transactions')->where('id', $trxId)->first();
            $createdTrx->customer_name = $customer->name;
            $createdTrx->customer_phone = $customer->phone;

            $pm = $createdTrx->payment_method_id
                ? DB::table('payment_methods')->where('id', $createdTrx->payment_method_id)->first()
                : null;
            $createdTrx->payment_method_name = $pm?->name ?? 'Tunai';

            $details = DB::table('transaction_details')
                ->where('transaction_id', $trxId)
                ->select(
                    'transaction_details.*',
                    'transaction_details.package_name_snapshot as package_name',
                    'transaction_details.unit_name_snapshot as unit_name'
                )
                ->get()
                ->toArray();

            return [
                'transaction' => $createdTrx,
                'details' => $details,
                'benefit' => $benefitResult,
                'change' => $change,
            ];
        });
    }

    /**
     * Tolak checkout jika total di layar kasir berbeda dari hitungan server
     * (promo baru mulai/berakhir atau cabang aktif berganti).
     */
    private function ensureTotalMatchesCashier(array $data, float $grandTotal, int $branchId): void
    {
        if (!isset($data['expected_total']) || abs((float) $data['expected_total'] - $grandTotal) < 1) {
            return;
        }

        // Kirim ulang nota yang sudah tersimpan tetap harus mengembalikan nota itu.
        $key = substr(trim((string) ($data['idempotency_key'] ?? '')), 0, 64);
        if ($key !== '' && DB::table('transactions')->where('idempotency_key', $key)->where('branch_id', $branchId)->exists()) {
            return;
        }

        throw new DomainException('Total tagihan berubah menjadi Rp ' . number_format($grandTotal, 0, ',', '.') . '. Periksa kembali sebelum menyimpan.');
    }

    /**
     * Resolve customer strictly within the active branch (isolated per branch).
     */
    private function resolveBranchCustomer(array $data, int $branchId): object
    {
        if (!empty($data['customer_id'])) {
            $customer = DB::table('customers')
                ->where('id', (int) $data['customer_id'])
                ->where('branch_id', $branchId)
                ->first();

            if (!$customer) {
                throw new DomainException('Pelanggan tidak ditemukan pada cabang aktif!');
            }
            if (strcasecmp(trim((string) $customer->name), 'Pelanggan Umum') === 0) {
                throw new DomainException('Nota wajib mencantumkan nama pelanggan asli, bukan Pelanggan Umum!');
            }
            return $customer;
        }

        $cleanName = trim((string) ($data['customer_name'] ?? ''));
        if ($cleanName === '' || strcasecmp($cleanName, 'Pelanggan Umum') === 0) {
            throw new DomainException('Nama pelanggan wajib diisi (tidak boleh kosong atau Pelanggan Umum)!');
        }

        if (!empty($data['customer_phone'])) {
            $phone = trim((string) $data['customer_phone']);
            $custLockKey = crc32("cust:{$branchId}:phone:{$phone}") & 0x7fffffff;
            DB::statement('SELECT pg_advisory_xact_lock(?)', [$custLockKey]);

            $customer = DB::table('customers')
                ->where('branch_id', $branchId)
                ->where('phone', $phone)
                ->first();

            if ($customer) {
                return $customer;
            }

            $newId = DB::table('customers')->insertGetId([
                'branch_id' => $branchId,
                'name' => $cleanName,
                'phone' => $phone,
                'customer_type' => 'umum',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            return DB::table('customers')->where('id', $newId)->first();
        }

        $custLockKey = crc32("cust:{$branchId}:name:" . strtolower($cleanName)) & 0x7fffffff;
        DB::statement('SELECT pg_advisory_xact_lock(?)', [$custLockKey]);

        $customer = DB::table('customers')
            ->where('branch_id', $branchId)
            ->where('name', $cleanName)
            ->first();

        if ($customer) {
            return $customer;
        }

        $newId = DB::table('customers')->insertGetId([
            'branch_id' => $branchId,
            'name' => $cleanName,
            'phone' => null,
            'customer_type' => 'umum',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        return DB::table('customers')->where('id', $newId)->first();
    }
}
