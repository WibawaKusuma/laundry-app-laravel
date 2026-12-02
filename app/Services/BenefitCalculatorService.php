<?php

namespace App\Services;

use DomainException;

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
     * Kalkulasi transaksi laundry murni (tanpa promo lama & tanpa poin member).
     */
    public function calculate(
        array $items,
        array|object|null $customer = null,
        bool $useReward = false,
        ?array $configs = null
    ): array {
        $this->validateFootwearSeparation($items);

        $subtotalNormal = 0.0;
        foreach ($items as $item) {
            $qty = (float) ($item['qty'] ?? $item->qty ?? 0);
            $price = (float) ($item['price'] ?? $item->price ?? 0);
            $subtotalNormal += ($qty * $price);
        }

        return [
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
            'can_earn_points' => false,
        ];
    }
}
