<?php

namespace App\Services\Promotions\Data;

use App\Models\LaundryPackage;

readonly class PromotionLineItem
{
    public function __construct(
        public ?int $laundryPackageId,
        public string $packageName,
        public ?string $categorySlug,
        public ?string $serviceTypeSlug,
        public ?string $unitCode,
        public string $qty,
        public int $unitPrice,
        public int $subtotal,
        public bool $isRewardEligible,
        public bool $isDailyPromoEligible,
        public bool $isShoesPromoEligible,
    ) {}

    public static function fromLaundryPackage(LaundryPackage $package, string|float|int $qty): self
    {
        $package->loadMissing(['category', 'serviceType', 'unit']);
        $qtyAsString = number_format((float) $qty, 3, '.', '');

        return new self(
            laundryPackageId: $package->id,
            packageName: $package->name,
            categorySlug: $package->category?->slug,
            serviceTypeSlug: $package->serviceType?->slug,
            unitCode: $package->unit?->code,
            qty: $qtyAsString,
            unitPrice: $package->price,
            subtotal: (int) round($package->price * (float) $qtyAsString),
            isRewardEligible: $package->is_reward_eligible,
            isDailyPromoEligible: $package->is_daily_promo_eligible,
            isShoesPromoEligible: $package->is_shoes_promo_eligible,
        );
    }
}
