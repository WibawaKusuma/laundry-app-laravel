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

    public function execute(array $data, ?int $cashierId = null): array
    {
        $branchId = (int) ($data['branch_id'] ?? 1);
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

            $enrichedItems[] = [
                'package_id' => $pkg->id,
                'name' => $pkg->name,
                'category_name' => $pkg->category_name,
                'unit_name' => $pkg->unit_name,
                'price' => (float) $pkg->price,
                'qty' => $qty,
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
        $paymentStatus = ($data['payment_status'] ?? 'lunas') === 'lunas' ? 'lunas' : 'belum_lunas';
        $paymentMethodId = !empty($data['payment_method_id']) ? (int) $data['payment_method_id'] : 1;
        $amountPaid = (float) ($data['amount_paid'] ?? 0);
        $grandTotal = (float) $benefitResult['grand_total'];

        $change = 0.0;
        if ($paymentStatus === 'lunas') {
            if ($paymentMethodId === 1 && $amountPaid < $grandTotal) {
                throw new DomainException('Uang tunai yang diterima kurang dari total tagihan!');
            }
            $change = max(0, $amountPaid - $grandTotal);
        }

        $estDays = (int) ($data['estimated_days'] ?? 2);
        $entryDate = now();
        $deadline = (clone $entryDate)->addDays($estDays);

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
            $amountPaid
        ) {
            // Generate Invoice Code with daily sequence
            $todayPrefix = 'INV-' . date('Ymd');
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
                'payment_method_id' => $paymentStatus === 'lunas' ? $paymentMethodId : null,
                'cashier_id' => $cashierId,
                'subtotal_normal' => $benefitResult['subtotal_normal'],
                'discount_total' => $benefitResult['discount_total'],
                'grand_total' => $benefitResult['grand_total'],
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

            // Insert Transaction Details
            foreach ($enrichedItems as $item) {
                DB::table('transaction_details')->insert([
                    'transaction_id' => $trxId,
                    'package_id' => $item['package_id'],
                    'qty' => $item['qty'],
                    'price' => $item['price'],
                    'subtotal' => $item['qty'] * $item['price'],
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

            $createdTrx = DB::table('transactions')->where('id', $trxId)->first();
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
                'amount_paid' => $amountPaid,
                'change' => $change,
            ];
        });
    }
}