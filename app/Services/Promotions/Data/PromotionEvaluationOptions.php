<?php

namespace App\Services\Promotions\Data;

readonly class PromotionEvaluationOptions
{
    public function __construct(
        public bool $redeemMemberReward = false,
        public string $memberRewardUnitCode = 'kg',
        public string $memberRewardFreeQty = '3.000',
        public string $memberRewardLabel = 'Reward Member Gratis 3 Kg',
    ) {}
}
