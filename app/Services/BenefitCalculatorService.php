<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Support\Facades\DB;

class BenefitCalculatorService
{
    public const EPSILON = 0.0000001;

    /**
     * Kalkulasi transaksi laundry + Promo Event aktif per cabang & multi-kategori.
     */
    public function calculate(
        array $items,
        array|object|null $customer = null,
        bool $useReward = false,
        ?array $configs = null,
        ?int $branchId = null
    ): array {
        $subtotalNormal = 0.0;
        $itemSubtotals = [];

        foreach ($items as $idx => $item) {
            $qty = (float) ($item['qty'] ?? $item->qty ?? 0);
            $price = (float) ($item['price'] ?? $item->price ?? 0);
            $lineTotal = round($qty * $price, 2);
            $itemSubtotals[$idx] = $lineTotal;
            $subtotalNormal += $lineTotal;
        }
        $subtotalNormal = round($subtotalNormal, 2);

        $discountTotal = 0.0;
        $promoId = null;
        $promoLabel = null;
        $promoType = null;
        $itemAllocations = [];

        if ($branchId !== null && $subtotalNormal > 0) {
            $promo = $this->findActivePromoForBranch($branchId);
            if ($promo) {
                $allowedCategoryIds = $promo->apply_to_all_categories
                    ? []
                    : $this->getPromoCategoryIds((int) $promo->id);
                $allServiceTypes = (bool) ($promo->apply_to_all_service_types ?? true);
                $allowedServiceTypeIds = $allServiceTypes
                    ? []
                    : $this->getPromoServiceTypeIds((int) $promo->id);

                $eligibleIndices = [];
                $eligibleSubtotal = 0.0;

                foreach ($items as $idx => $item) {
                    $catId = (int) ($item['category_id'] ?? $item->category_id ?? 0);
                    $svcId = (int) ($item['service_type_id'] ?? $item->service_type_id ?? 0);
                    $catMatch = $promo->apply_to_all_categories || in_array($catId, $allowedCategoryIds, true);
                    $svcMatch = $allServiceTypes || in_array($svcId, $allowedServiceTypeIds, true);
                    if ($catMatch && $svcMatch && $itemSubtotals[$idx] > 0) {
                        $eligibleIndices[] = $idx;
                        $eligibleSubtotal += $itemSubtotals[$idx];
                    }
                }
                $eligibleSubtotal = round($eligibleSubtotal, 2);

                if ($eligibleSubtotal > 0 && $eligibleSubtotal >= (float) $promo->min_order_amount) {
                    $discountTotal = $this->computePromoDiscount($promo, $eligibleSubtotal);
                    if ($discountTotal > 0) {
                        $promoId = (int) $promo->id;
                        $promoType = $promo->discount_type;
                        $promoLabel = $this->formatPromoLabel($promo);
                        $itemAllocations = $this->allocateDiscount($eligibleIndices, $itemSubtotals, $eligibleSubtotal, $discountTotal, count($items));
                    }
                }
            }
        }

        $grandTotal = max(0.0, round($subtotalNormal - $discountTotal, 2));

        return [
            'subtotal_normal' => $subtotalNormal,
            'discount_total' => $discountTotal,
            'grand_total' => $grandTotal,
            'benefit_type' => $promoId ? 'promo_event' : null,
            'benefit_description' => $promoLabel,
            'reward_points_used' => 0,
            'reward_free_qty' => 0.0,
            'promo_id' => $promoId,
            'promo_type' => $promoType,
            'promo_min_qty' => 0.0,
            'promo_free_qty' => 0.0,
            'promo_unit' => null,
            'promo_label' => $promoLabel,
            'item_allocations' => $itemAllocations,
            'can_earn_points' => false,
        ];
    }

    private function findActivePromoForBranch(int $branchId): ?object
    {
        try {
            $now = now();
            return DB::table('promos')
                ->where('is_active', true)
                ->where('start_at', '<=', $now)
                ->where('end_at', '>=', $now)
                ->where(function ($q) use ($branchId) {
                    $q->where('apply_to_all_branches', true)
                        ->orWhereExists(function ($sub) use ($branchId) {
                            $sub->select(DB::raw(1))
                                ->from('promo_branches')
                                ->whereColumn('promo_branches.promo_id', 'promos.id')
                                ->where('promo_branches.branch_id', $branchId);
                        });
                })
                ->orderBy('id')
                ->first();
        } catch (\Throwable) {
            return null;
        }
    }

    private function getPromoCategoryIds(int $promoId): array
    {
        try {
            return DB::table('promo_categories')
                ->where('promo_id', $promoId)
                ->pluck('category_id')
                ->map(fn ($id) => (int) $id)
                ->all();
        } catch (\Throwable) {
            return [];
        }
    }

    private function getPromoServiceTypeIds(int $promoId): array
    {
        try {
            return DB::table('promo_service_types')
                ->where('promo_id', $promoId)
                ->pluck('service_type_id')
                ->map(fn ($id) => (int) $id)
                ->all();
        } catch (\Throwable) {
            return [];
        }
    }

    private function computePromoDiscount(object $promo, float $eligibleSubtotal): float
    {
        $val = (float) $promo->discount_value;
        if ($promo->discount_type === 'percentage') {
            $discount = round($eligibleSubtotal * ($val / 100), 2);
            if ($promo->max_discount_amount !== null && (float) $promo->max_discount_amount > 0) {
                $discount = min($discount, (float) $promo->max_discount_amount);
            }
            return min($discount, $eligibleSubtotal);
        }

        return min(round($val, 2), $eligibleSubtotal);
    }

    private function formatPromoLabel(object $promo): string
    {
        $val = (float) $promo->discount_value;
        if ($promo->discount_type === 'percentage') {
            $pct = rtrim(rtrim(number_format($val, 2, '.', ''), '0'), '.');
            return "{$promo->name} ({$pct}%)";
        }

        $rp = number_format($val, 0, ',', '.');
        return "{$promo->name} (Rp {$rp})";
    }

    private function allocateDiscount(array $eligibleIndices, array $itemSubtotals, float $eligibleSubtotal, float $discountTotal, int $totalItems): array
    {
        $allocations = array_fill(0, $totalItems, 0.0);
        if (empty($eligibleIndices) || $eligibleSubtotal <= 0 || $discountTotal <= 0) {
            return $allocations;
        }

        $remaining = $discountTotal;
        $lastPos = count($eligibleIndices) - 1;

        foreach ($eligibleIndices as $pos => $idx) {
            $lineTotal = $itemSubtotals[$idx];
            if ($pos === $lastPos) {
                $allocations[$idx] = min($lineTotal, round($remaining, 2));
            } else {
                $share = min($lineTotal, round(($lineTotal / $eligibleSubtotal) * $discountTotal, 2));
                $allocations[$idx] = $share;
                $remaining = round($remaining - $share, 2);
            }
        }

        return $allocations;
    }
}
