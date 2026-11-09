<?php

namespace App\Actions\Tenant;

use App\Services\BenefitCalculatorService;
use App\Services\PointLedgerService;
use DomainException;
use Illuminate\Support\Facades\DB;

class CreateTransactionAction
{
    public function __construct(
        protected BenefitCalculatorService $calculator,
        protected PointLedgerService $pointLedger
    ) {}

    public function execute(array $data, mixed $cashierOrUser = null): array
    {
        $cashierId = is_object($cashierOrUser) ? ($cashierOrUser->id ?? null) : (is_numeric($cashierOrUser) ? (int) $cashierOrUser : null);
        $currentUser = is_object($cashierOrUser) ? $cashierOrUser : ($cashierId ? DB::table('users')->where('id', $cashierId)->first() : null);

        // Security: Branch Scoping Guard (OWASP BOLA Protection)
        // If logged-in user is a cashier/admin_cabang with an assigned branch, enforce their branch strictly.
        // Only owners (who oversee all branches) are allowed to specify/switch branch_id.
        if ($currentUser && !empty($currentUser->branch_id) && ($currentUser->role ?? '') !== 'owner') {
            $branchId = (int) $currentUser->branch_id;
        } else {
            $branchId = (int) ($data['branch_id'] ?? $currentUser?->branch_id ?? 1);
        }
        $itemsInput = $data['items'] ?? [];
        if (empty($itemsInput)) {
            throw new DomainException('Keranjang belanja tidak boleh kosong!');
        }

        // 1. Resolve Customer
        $customer = null;
        if (!empty($data['customer_id'])) {
            $customer = DB::table('customers')->where('id', $data['customer_id'])->first();
        } elseif (!empty($data['customer_phone'])) {
            $phone = trim($data['customer_phone']);
            $customer = DB::table('customers')->where('phone', $phone)->first();
            if (!$customer && !empty($data['customer_name'])) {
                $newId = DB::table('customers')->insertGetId([
                    'branch_id' => $branchId,
                    'name' => trim($data['customer_name']),
                    'phone' => $phone,
                    'customer_type' => 'umum',
                    'member_points' => 0,
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $customer = DB::table('customers')->where('id', $newId)->first();
            }
        } elseif (!empty($data['customer_name']) && trim($data['customer_name']) !== 'Pelanggan Umum') {
            $name = trim($data['customer_name']);
            $customer = DB::table('customers')->where('name', $name)->where('branch_id', $branchId)->first();
            if (!$customer) {
                $newId = DB::table('customers')->insertGetId([
                    'branch_id' => $branchId,
                    'name' => $name,
                    'phone' => '-',
                    'customer_type' => 'umum',
                    'member_points' => 0,
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $customer = DB::table('customers')->where('id', $newId)->first();
            }
        }

        // Fallback to default generic walk-in customer for the branch
        if (!$customer) {
            $customer = DB::table('customers')
                ->where('branch_id', $branchId)
                ->where('name', 'Pelanggan Umum')
                ->first();

            if (!$customer) {
                $customer = DB::table('customers')->where('name', 'Pelanggan Umum')->first();
            }

            if (!$customer) {
                $defaultId = DB::table('customers')->insertGetId([
                    'branch_id' => $branchId,
                    'name' => 'Pelanggan Umum',
                    'phone' => '-',
                    'customer_type' => 'umum',
                    'member_points' => 0,
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $customer = DB::table('customers')->where('id', $defaultId)->first();
            }
        }

        $customerType = $customer->customer_type ?? 'umum';
        $useReward = (bool) ($data['use_reward'] ?? false);

        // 2. Fetch Packages and enrich items
        $packageIds = array_column($itemsInput, 'package_id');
        $packages = DB::table('packages')
            ->leftJoin('units', 'packages.unit_id', '=', 'units.id')
            ->leftJoin('categories', 'packages.category_id', '=', 'categories.id')
            ->whereIn('packages.id', $packageIds)
            ->select('packages.*', 'units.name as unit_name', 'categories.name as category_name')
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
                'name' => $pkg->name,
                'category_name' => $pkg->category_name,
                'unit_name' => $pkg->unit_name,
                'price' => (float) $pkg->price,
                'qty' => $qty,
                'piece_count' => $pcs,
                'customer_notes' => $input['notes'] ?? null,
            ];
        }

        // 3. Benefit Calculation
        $benefitResult = $this->calculator->calculate(
            $enrichedItems,
            $customer,
            $useReward
        );

        // 4. Payment Preparation
        $rawPaymentStatus = strtolower($data['payment_status'] ?? 'lunas');
        $grandTotal = (float) $benefitResult['grand_total'];
        $amountTendered = (float) ($data['amount_paid'] ?? 0);
        $paymentMethodId = !empty($data['payment_method_id']) ? (int) $data['payment_method_id'] : 1;

        $paymentStatus = 'belum_lunas';
        $paidAmount = 0.0;
        $change = 0.0;
        $remainingBalance = $grandTotal;

        if ($rawPaymentStatus === 'lunas') {
            if ($paymentMethodId === 1 && $amountTendered < $grandTotal) {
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

        // Calculate deadline automatically based on the longest duration in the cart
        $maxDurationHours = 0;
        foreach ($enrichedItems as $item) {
            $pkg = $packages->get($item['package_id']);
            $maxDurationHours = max($maxDurationHours, (int) ($pkg->duration_hours ?? 0));
        }

        if ($maxDurationHours > 0) {
            $deadline = (clone $entryDate)->addHours($maxDurationHours);
        } else {
            $estDays = (int) ($data['estimated_days'] ?? 2);
            $deadline = (clone $entryDate)->addDays($estDays);
        }

        // 5. Atomic DB Insertion
        return DB::transaction(function () use (
            $branchId,
            $customer,
            $customerType,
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
            $data
        ) {
            // Branch-based invoice numbering
            $branch = DB::table('branches')->where('id', $branchId)->first();
            $bCode = $branch ? strtoupper(substr(preg_replace('/[^a-zA-Z0-9]/', '', $branch->slug), 0, 3)) : 'DMS';
            $todayPrefix = "INV-{$bCode}-" . date('Ymd');

            $latestTrx = DB::table('transactions')
                ->where('invoice_code', 'LIKE', "{$todayPrefix}-%")
                ->orderBy('id', 'desc')
                ->lockForUpdate()
                ->first();

            $seq = 1;
            if ($latestTrx && preg_match('/-(\d{4})$/', $latestTrx->invoice_code, $matches)) {
                $seq = ((int) $matches[1]) + 1;
            }
            $invoiceCode = sprintf('%s-%04d', $todayPrefix, $seq);

            // Insert Transaction (Locked Billing Snapshot)
            $trxId = DB::table('transactions')->insertGetId([
                'branch_id' => $branchId,
                'invoice_code' => $invoiceCode,
                'customer_id' => $customer?->id,
                'customer_type' => $customerType,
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
                'grand_total' => $benefitResult['grand_total'],
                'paid_amount' => $paidAmount,
                'change_amount' => $change,
                'remaining_balance' => $remainingBalance,
                'benefit_type' => $benefitResult['benefit_type'],
                'benefit_description' => $benefitResult['benefit_description'],
                'locked_promo_type' => $benefitResult['promo_type'],
                'locked_promo_min_qty' => $benefitResult['promo_min_qty'],
                'locked_promo_free_qty' => $benefitResult['promo_free_qty'],
                'locked_promo_unit' => $benefitResult['promo_unit'],
                'locked_promo_label' => $benefitResult['promo_label'],
                'locked_reward_points_used' => $benefitResult['reward_points_used'],
                'locked_reward_free_qty' => $benefitResult['reward_free_qty'],
                'snapshot_calculated_at' => $entryDate,
                'created_at' => $entryDate,
                'updated_at' => $entryDate,
            ]);

            // Insert Transaction Details with individual piece counts and allocated discount snapshot
            $allocationsByPkg = [];
            foreach ($benefitResult['item_allocations'] ?? [] as $alloc) {
                $pkgId = (int) ($alloc['package_id'] ?? 0);
                if ($pkgId > 0) {
                    if (!isset($allocationsByPkg[$pkgId])) {
                        $allocationsByPkg[$pkgId] = ['free_qty' => 0.0, 'discount' => 0.0];
                    }
                    $allocationsByPkg[$pkgId]['free_qty'] += (float) ($alloc['free_qty'] ?? 0);
                    $allocationsByPkg[$pkgId]['discount'] += (float) ($alloc['discount'] ?? 0);
                }
            }

            foreach ($enrichedItems as $item) {
                $pkgId = (int) $item['package_id'];
                $itemFreeQty = 0.0;
                $itemDiscount = 0.0;

                if (isset($allocationsByPkg[$pkgId]) && $allocationsByPkg[$pkgId]['free_qty'] > 0) {
                    $availFree = $allocationsByPkg[$pkgId]['free_qty'];
                    $takeFree = min($availFree, (float) $item['qty']);
                    $itemFreeQty = round($takeFree, 2);
                    $itemDiscount = round($takeFree * (float) $item['price'], 2);

                    $allocationsByPkg[$pkgId]['free_qty'] -= $takeFree;
                    $allocationsByPkg[$pkgId]['discount'] -= $itemDiscount;
                }

                $qtyCharged = max(0, (float) $item['qty'] - $itemFreeQty);
                $grossSubtotal = round((float) $item['qty'] * (float) $item['price'], 2);

                DB::table('transaction_details')->insert([
                    'transaction_id' => $trxId,
                    'package_id' => $item['package_id'],
                    'qty' => $item['qty'],
                    'qty_actual' => $item['qty'],
                    'qty_free' => $itemFreeQty,
                    'qty_charged' => $qtyCharged,
                    'price' => $item['price'],
                    'discount_amount' => $itemDiscount,
                    'subtotal' => $grossSubtotal,
                    'piece_count' => $item['piece_count'],
                    'customer_notes' => $item['customer_notes'],
                    'is_cancelled' => false,
                    'created_at' => $entryDate,
                    'updated_at' => $entryDate,
                ]);
            }

            // Deduct member points if reward member benefit used
            if ($benefitResult['benefit_type'] === 'reward_member' && $benefitResult['reward_points_used'] > 0 && $customer) {
                $this->pointLedger->redeemPointsForReward(
                    $customer->id,
                    $trxId,
                    $benefitResult['reward_points_used'],
                    $cashierId
                );
            }

            // Record Initial Payment Log if payment made at POS (Lunas or DP)
            if ($paidAmount > 0) {
                $activeShift = DB::table('cash_shifts')
                    ->where('user_id', $cashierId)
                    ->where('branch_id', $branchId)
                    ->where('status', 'open')
                    ->first();

                DB::table('transaction_payments')->insert([
                    'transaction_id' => $trxId,
                    'branch_id' => $branchId,
                    'cash_shift_id' => $activeShift?->id,
                    'cashier_id' => $cashierId ?? 1,
                    'payment_type' => $paymentStatus === 'lunas' ? 'lunas_awal' : 'dp',
                    'amount' => $paidAmount,
                    'tendered' => $amountTendered,
                    'change_due' => $change,
                    'payment_method_id' => $paymentMethodId,
                    'reference_number' => $data['reference_number'] ?? null,
                    'notes' => $data['payment_notes'] ?? null,
                    'paid_at' => $entryDate,
                    'created_at' => $entryDate,
                    'updated_at' => $entryDate,
                ]);
            }

            // Record Initial Order Status Log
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
            if ($customer) {
                $createdTrx->customer_name = $customer->name;
                $createdTrx->customer_phone = $customer->phone;
            }
            $details = DB::table('transaction_details')
                ->leftJoin('packages', 'transaction_details.package_id', '=', 'packages.id')
                ->leftJoin('units', 'packages.unit_id', '=', 'units.id')
                ->where('transaction_details.transaction_id', $trxId)
                ->select('transaction_details.*', 'packages.name as package_name', 'units.name as unit_name')
                ->get()
                ->toArray();

            return [
                'transaction' => $createdTrx,
                'details' => $details,
                'customer' => $customer,
                'amount_paid' => $amountTendered,
                'change' => $change,
            ];
        });
    }
}