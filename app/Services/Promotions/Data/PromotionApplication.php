<?php

namespace App\Services\Promotions\Data;

use App\Enums\BenefitType;
use App\Enums\PromotionType;
use App\Models\PromotionRule;

readonly class PromotionApplication
{
    public function __construct(
        public ?int $promotionRuleId,
        public PromotionType $type,
        public BenefitType $benefitType,
        public string $label,
        public string $eligibleQty,
        public string $freeQty,
        public ?string $unitCode,
        public int $discountAmount,
        public int $priority,
        public string $conflictKey,
        public bool $isExclusive,
        public ?array $ruleSnapshot,
        public array $calculationDetail,
    ) {}

    public static function fromRule(
        PromotionRule $rule,
        BenefitType $benefitType,
        string $eligibleQty,
        string $freeQty,
        int $discountAmount,
        string $conflictKey,
        bool $isExclusive,
        array $calculationDetail,
    ): self {
        return new self(
            promotionRuleId: $rule->id,
            type: $rule->type,
            benefitType: $benefitType,
            label: $rule->label,
            eligibleQty: $eligibleQty,
            freeQty: $freeQty,
            unitCode: $rule->unit_code,
            discountAmount: $discountAmount,
            priority: $rule->priority,
            conflictKey: $conflictKey,
            isExclusive: $isExclusive,
            ruleSnapshot: [
                'id' => $rule->id,
                'type' => $rule->type->value,
                'name' => $rule->name,
                'label' => $rule->label,
                'priority' => $rule->priority,
                'min_qty' => $rule->min_qty,
                'free_qty' => $rule->free_qty,
                'unit_code' => $rule->unit_code,
                'conditions' => $rule->conditions,
            ],
            calculationDetail: $calculationDetail,
        );
    }

    public static function memberReward(
        string $label,
        string $eligibleQty,
        string $freeQty,
        ?string $unitCode,
        int $discountAmount,
        array $calculationDetail,
    ): self {
        return new self(
            promotionRuleId: null,
            type: PromotionType::RewardMember,
            benefitType: BenefitType::RewardMember,
            label: $label,
            eligibleQty: $eligibleQty,
            freeQty: $freeQty,
            unitCode: $unitCode,
            discountAmount: $discountAmount,
            priority: 0,
            conflictKey: 'global:reward_member',
            isExclusive: true,
            ruleSnapshot: null,
            calculationDetail: $calculationDetail,
        );
    }

    public function toAppliedPromotionAttributes(): array
    {
        return [
            'promotion_rule_id' => $this->promotionRuleId,
            'type' => $this->type,
            'label' => $this->label,
            'eligible_qty' => $this->eligibleQty,
            'free_qty' => $this->freeQty,
            'unit_code' => $this->unitCode,
            'discount_amount' => $this->discountAmount,
            'rule_snapshot' => $this->ruleSnapshot,
            'calculation_detail' => $this->calculationDetail,
        ];
    }
}
