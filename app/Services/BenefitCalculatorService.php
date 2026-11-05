<?php

namespace App\Services;

use DomainException;
use Illuminate\Support\Facades\DB;

class BenefitCalculatorService
{
    const EPSILON = 0.0000001;

    /**
     * Memeriksa apakah item merupakan alas kaki (sepatu/sandal).
     */
    public function isFootwearItem(array|object $item): bool
    {
        $unit = strtolower(trim((string) ($item['unit_name'] ?? $item->unit_name ?? $item['unit'] ?? '')));
        $pkgName = strtolower(trim((string) ($item['name'] ?? $item->name ?? $item['package_name'] ?? '')));
        $catName = strtolower(trim((string) ($item['category_name'] ?? $item->category_name ?? '')));

        return in_array($unit, ['pasang', 'pair', 'pairs'], true) 
            || str_contains($pkgName, 'sepatu') 
            || str_contains($pkgName, 'sandal')
            || str_contains($catName, 'sepatu');
    }

    /**
     * Memeriksa apakah item memenuhi syarat Cuci Komplit kiloan.
     */
    public function isCuciKomplitKiloan(array|object $item): bool
    {
        $unit = strtolower(trim((string) ($item['unit_name'] ?? $item->unit_name ?? $item['unit'] ?? '')));
        $name = strtolower(trim((string) ($item['name'] ?? $item->name ?? $item['package_name'] ?? '')));

        $isKg = in_array($unit, ['kg', 'kgs', 'kilo', 'kilogram'], true);
        return $isKg && str_contains($name, 'cuci komplit');
    }

    /**
     * Memeriksa apakah item berhak atas Reward Member (Cuci Komplit Reguler / Satu Hari, non-Express).
     */
    public function isRewardMemberEligible(array|object $item): bool
    {
        if (!$this->isCuciKomplitKiloan($item)) {
            return false;
        }

        $name = strtolower(trim((string) ($item['name'] ?? $item->name ?? $item['package_name'] ?? '')));
        if (str_contains($name, 'express')) {
            return false;
        }

        return str_contains($name, 'reguler') || str_contains($name, 'satu hari');
    }

    /**
     * Memeriksa apakah item dapat menghasilkan +1 poin member saat pesanan selesai.
     */
    public function isPointEarningItem(array|object $item): bool
    {
        if ($this->isFootwearItem($item)) {
            return false;
        }

        $name = strtolower(trim((string) ($item['name'] ?? $item->name ?? $item['package_name'] ?? '')));
        return str_contains($name, 'cuci komplit') || str_contains($name, 'cuci lipat');
    }

    /**
     * Validasi Invariant: Alas kaki / sepatu HARUS dipisah dari pakaian/kiloan.
     */
    public function validateFootwearSeparation(array $items): void
    {
        $hasFootwear = false;
        $hasGarment = false;

        foreach ($items as $item) {
            if ($this->isFootwearItem($item)) {
                $hasFootwear = true;
            } else {
                $hasGarment = true;
            }
        }

        if ($hasFootwear && $hasGarment) {
            throw new DomainException('Nota alas kaki/sepatu wajib dibuat terpisah dan tidak boleh dicampur dengan pakaian/kiloan!');
        }
    }

    /**
     * Kalkulasi benefit utama (1 Nota = Max 1 Benefit).
     */
    public function calculate(
        array $items,
        array|object|null $customer = null,
        bool $useReward = false,
        ?array $configs = null
    ): array {
        $this->validateFootwearSeparation($items);

        if ($configs === null) {
            try {
                $configs = DB::table('configs')->pluck('value', 'key')->toArray();
            } catch (\Throwable $e) {
                $configs = [];
            }
        }

        $subtotalNormal = 0.0;
        $orderCanEarnPoints = false;

        foreach ($items as $item) {
            $qty = (float) ($item['qty'] ?? $item->qty ?? 0);
            $price = (float) ($item['price'] ?? $item->price ?? 0);
            $subtotalNormal += ($qty * $price);

            if ($this->isPointEarningItem($item)) {
                $orderCanEarnPoints = true;
            }
        }

        $result = [
            'subtotal_normal' => round($subtotalNormal, 2),
            'discount_total' => 0.0,
            'grand_total' => round($subtotalNormal, 2),
            'benefit_type' => null,
            'benefit_description' => null,
            'reward_points_used' => 0,
            'reward_free_qty' => 0.0,
            'promo_type' => null,
            'promo_min_qty' => 0.0,
            'promo_free_qty' => 0.0,
            'promo_unit' => null,
            'promo_label' => null,
            'item_allocations' => [],
            'can_earn_points' => $orderCanEarnPoints,
        ];

        // Mitra strictly gets NO Promos, NO Rewards, NO Points
        $customerType = 'umum';
        $customerPoints = 0;
        if ($customer !== null) {
            if (is_array($customer)) {
                $customerType = (string) ($customer['customer_type'] ?? $customer['type'] ?? 'umum');
                $customerPoints = (int) ($customer['member_points'] ?? 0);
            } else {
                $customerType = (string) ($customer->customer_type ?? $customer->type ?? 'umum');
                $customerPoints = (int) ($customer->member_points ?? 0);
            }
        }

        if ($customerType === 'mitra') {
            $result['can_earn_points'] = false;
            return $result;
        }

        // ==========================================
        // PRIORITAS 1: REWARD MEMBER
        // ==========================================
        $rewardThreshold = (int) ($configs['reward_member_batas_poin'] ?? 8);
        $rewardFreeQty = (float) ($configs['reward_member_gratis_qty'] ?? 3);
        $enablePoints = (bool) ($configs['enable_point_system'] ?? true);

        if ($enablePoints && $useReward && $customerPoints >= $rewardThreshold && $rewardFreeQty > 0) {
            $eligibleRewardItems = array_filter($items, fn($i) => $this->isRewardMemberEligible($i));

            if (!empty($eligibleRewardItems)) {
                $allocation = $this->allocateToCheapest($eligibleRewardItems, $rewardFreeQty);
                if ($allocation['discount'] > 0) {
                    $result['benefit_type'] = 'reward_member';
                    $result['benefit_description'] = 'Reward Member Gratis Cuci ' . $this->formatQty($allocation['qty_discounted']) . ' Kg';
                    $result['discount_total'] = round($allocation['discount'], 2);
                    $result['grand_total'] = round(max(0, $subtotalNormal - $allocation['discount']), 2);
                    $result['reward_points_used'] = $rewardThreshold;
                    $result['reward_free_qty'] = $allocation['qty_discounted'];
                    $result['item_allocations'] = $allocation['allocations'];
                    return $result;
                }
            }
        }

        // Check if auto discounts are globally enabled
        $autoDiscounts = (bool) ($configs['enable_auto_discounts'] ?? true);
        if (!$autoDiscounts) {
            return $result;
        }

        // ==========================================
        // PRIORITAS 2: PROMO OPENING
        // ==========================================
        $promoOpeningActive = (bool) ($configs['promo_opening_aktif'] ?? false);
        $promoOpeningFreeQty = (float) ($configs['promo_opening_gratis_qty'] ?? 3);
        $promoOpeningLabel = (string) ($configs['promo_opening_label'] ?? 'Promo Opening');

        if ($promoOpeningActive && $promoOpeningFreeQty > 0) {
            $eligibleOpening = array_filter($items, fn($i) => $this->isCuciKomplitKiloan($i));
            $totalKg = array_sum(array_map(fn($i) => (float) ($i['qty'] ?? $i->qty ?? 0), $eligibleOpening));

            if ($totalKg > ($promoOpeningFreeQty + self::EPSILON)) {
                $allocation = $this->allocateToCheapest($eligibleOpening, $promoOpeningFreeQty);
                if ($allocation['discount'] > 0) {
                    $cleanOpeningLabel = trim(str_ireplace(['Gratis Cuci 3 Kg', 'Gratis 3 Kg'], '', $promoOpeningLabel));
                    $cleanOpeningLabel = empty($cleanOpeningLabel) ? 'Promo Opening' : $cleanOpeningLabel;

                    $result['benefit_type'] = 'promo_opening';
                    $result['benefit_description'] = $cleanOpeningLabel . ' (-' . $this->formatQty($allocation['qty_discounted']) . ' Kg)';
                    $result['discount_total'] = round($allocation['discount'], 2);
                    $result['grand_total'] = round(max(0, $subtotalNormal - $allocation['discount']), 2);
                    $result['promo_type'] = 'promo_opening';
                    $result['promo_min_qty'] = $promoOpeningFreeQty;
                    $result['promo_free_qty'] = $allocation['qty_discounted'];
                    $result['promo_unit'] = 'kg';
                    $result['promo_label'] = $cleanOpeningLabel;
                    $result['item_allocations'] = $allocation['allocations'];
                    return $result;
                }
            }
        }

        // ==========================================
        // PRIORITAS 3: PROMO DAILY
        // ==========================================
        $promoDailyActive = (bool) ($configs['promo_daily_aktif'] ?? false);
        $promoDailyMinKg = (float) ($configs['promo_daily_min_kg'] ?? 7);
        $promoDailyFreeQty = (float) ($configs['promo_daily_gratis_qty'] ?? 1);
        $promoDailyLabel = (string) ($configs['promo_daily_label'] ?? 'Promo Min. 7 Kg');

        if ($promoDailyActive && $promoDailyMinKg > 0 && $promoDailyFreeQty > 0) {
            $eligibleDaily = array_filter($items, fn($i) => $this->isCuciKomplitKiloan($i));
            $totalKg = array_sum(array_map(fn($i) => (float) ($i['qty'] ?? $i->qty ?? 0), $eligibleDaily));

            if ($totalKg >= ($promoDailyMinKg - self::EPSILON)) {
                $multiples = (int) floor(($totalKg + self::EPSILON) / $promoDailyMinKg);
                $totalFreeKg = min($totalKg, $multiples * $promoDailyFreeQty);

                $allocation = $this->allocateToCheapest($eligibleDaily, $totalFreeKg);
                if ($allocation['discount'] > 0) {
                    $cleanDailyLabel = trim(str_ireplace(['Minimal 7 Kg Gratis 1 Kg', 'Gratis 1 Kg'], '', $promoDailyLabel));
                    $cleanDailyLabel = empty($cleanDailyLabel) ? 'Promo Min. 7 Kg' : $cleanDailyLabel;

                    $result['benefit_type'] = 'promo_daily';
                    $result['benefit_description'] = $cleanDailyLabel . ' (-' . $this->formatQty($allocation['qty_discounted']) . ' Kg)';
                    $result['discount_total'] = round($allocation['discount'], 2);
                    $result['grand_total'] = round(max(0, $subtotalNormal - $allocation['discount']), 2);
                    $result['promo_type'] = 'promo_daily';
                    $result['promo_min_qty'] = $promoDailyMinKg;
                    $result['promo_free_qty'] = $allocation['qty_discounted'];
                    $result['promo_unit'] = 'kg';
                    $result['promo_label'] = $cleanDailyLabel;
                    $result['item_allocations'] = $allocation['allocations'];
                    return $result;
                }
            }
        }

        // ==========================================
        // PRIORITAS 4: PROMO SEPATU
        // ==========================================
        $promoSepatuActive = (bool) ($configs['promo_sepatu_aktif'] ?? false);
        $promoSepatuMinPasang = (float) ($configs['promo_sepatu_min_pasang'] ?? 5);
        $promoSepatuFreeQty = (float) ($configs['promo_sepatu_gratis_qty'] ?? 1);
        $promoSepatuLabel = (string) ($configs['promo_sepatu_label'] ?? 'Promo Sepatu 5 Pasang');

        if ($promoSepatuActive && $promoSepatuMinPasang > 0 && $promoSepatuFreeQty > 0) {
            $eligibleSepatu = array_filter($items, fn($i) => $this->isFootwearItem($i));
            $totalPasang = array_sum(array_map(fn($i) => (float) ($i['qty'] ?? $i->qty ?? 0), $eligibleSepatu));

            if ($totalPasang >= ($promoSepatuMinPasang - self::EPSILON)) {
                $multiples = (int) floor(($totalPasang + self::EPSILON) / $promoSepatuMinPasang);
                $totalFreePasang = min($totalPasang, $multiples * $promoSepatuFreeQty);

                $allocation = $this->allocateToCheapest($eligibleSepatu, $totalFreePasang);
                if ($allocation['discount'] > 0) {
                    $cleanSepatuLabel = trim(str_ireplace(['5 Pasang Gratis 1 Pasang', 'Gratis 1 Pasang'], '', $promoSepatuLabel));
                    $cleanSepatuLabel = empty($cleanSepatuLabel) ? 'Promo Sepatu 5 Pasang' : $cleanSepatuLabel;

                    $result['benefit_type'] = 'promo_sepatu';
                    $result['benefit_description'] = $cleanSepatuLabel . ' (-' . $this->formatQty($allocation['qty_discounted']) . ' Pasang)';
                    $result['discount_total'] = round($allocation['discount'], 2);
                    $result['grand_total'] = round(max(0, $subtotalNormal - $allocation['discount']), 2);
                    $result['promo_type'] = 'promo_sepatu';
                    $result['promo_min_qty'] = $promoSepatuMinPasang;
                    $result['promo_free_qty'] = $allocation['qty_discounted'];
                    $result['promo_unit'] = 'pasang';
                    $result['promo_label'] = $cleanSepatuLabel;
                    $result['item_allocations'] = $allocation['allocations'];
                    return $result;
                }
            }
        }

        return $result;
    }

    /**
     * Mengalokasikan kuantiti gratis ke item termurah terlebih dahulu.
     */
    private function allocateToCheapest(array $items, float $freeQty): array
    {
        $sortedItems = array_values($items);
        usort($sortedItems, function ($a, $b) {
            $priceA = (float) ($a['price'] ?? $a->price ?? 0);
            $priceB = (float) ($b['price'] ?? $b->price ?? 0);
            if (abs($priceA - $priceB) < self::EPSILON) {
                $idA = (int) ($a['id'] ?? $a->id ?? 0);
                $idB = (int) ($b['id'] ?? $b->id ?? 0);
                return $idA <=> $idB;
            }
            return $priceA <=> $priceB;
        });

        $remainingFree = $freeQty;
        $totalDiscount = 0.0;
        $totalQtyDiscounted = 0.0;
        $allocations = [];

        foreach ($sortedItems as $item) {
            if ($remainingFree <= self::EPSILON) {
                break;
            }

            $itemQty = (float) ($item['qty'] ?? $item->qty ?? 0);
            $itemPrice = (float) ($item['price'] ?? $item->price ?? 0);
            $itemId = $item['package_id'] ?? $item['id'] ?? $item->id ?? null;

            if ($itemQty <= 0) {
                continue;
            }

            $takeQty = min($remainingFree, $itemQty);
            $discountAmount = $takeQty * $itemPrice;

            $totalDiscount += $discountAmount;
            $totalQtyDiscounted += $takeQty;
            $remainingFree -= $takeQty;

            $allocations[] = [
                'package_id' => $itemId,
                'free_qty' => $takeQty,
                'discount' => $discountAmount,
            ];
        }

        return [
            'discount' => $totalDiscount,
            'qty_discounted' => $totalQtyDiscounted,
            'allocations' => $allocations,
        ];
    }

    private function formatQty(float $qty): string
    {
        return rtrim(rtrim(number_format($qty, 2, '.', ''), '0'), '.');
    }
}