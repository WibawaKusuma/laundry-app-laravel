<?php

namespace App\Services\Promotions\Data;

use App\Enums\BenefitType;

readonly class PromotionEvaluationResult
{
    /**
     * @param  array<int, PromotionApplication>  $applications
     * @param  array<int, PromotionApplication>  $candidates
     */
    public function __construct(
        public int $subtotalNormal,
        public int $discountTotal,
        public int $grandTotal,
        public ?BenefitType $benefitType,
        public ?string $benefitDescription,
        public array $applications,
        public array $candidates,
    ) {}

    public function toBillingSnapshotAttributes(): array
    {
        return [
            'subtotal_normal' => $this->subtotalNormal,
            'discount_total' => $this->discountTotal,
            'grand_total' => $this->grandTotal,
            'benefit_type' => $this->benefitType,
            'benefit_description' => $this->benefitDescription,
            'rule_snapshot' => array_map(
                fn (PromotionApplication $application): array => [
                    'type' => $application->type->value,
                    'label' => $application->label,
                    'discount_amount' => $application->discountAmount,
                    'rule' => $application->ruleSnapshot,
                ],
                $this->applications,
            ),
            'snapshotted_at' => now(),
        ];
    }
}
