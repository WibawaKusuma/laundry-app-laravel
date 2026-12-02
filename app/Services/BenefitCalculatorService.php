<?php

namespace App\Services;

use DomainException;

class BenefitCalculatorService
{
    const EPSILON = 0.0000001;

    /**
     * Kalkulasi transaksi laundry murni (tanpa promo lama, tanpa poin member, dan bebas campur item).
     */
    public function calculate(
        array $items,
        array|object|null $customer = null,
        bool $useReward = false,
        ?array $configs = null
    ): array {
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
