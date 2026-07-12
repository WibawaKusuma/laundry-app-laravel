<?php

namespace App\Services\Promotions;

use App\Enums\BenefitType;
use App\Services\Promotions\Data\PromotionApplication;

class PromotionConflictResolver
{
    /**
     * @param  array<int, PromotionApplication>  $candidates
     * @return array<int, PromotionApplication>
     */
    public function resolve(array $candidates): array
    {
        if ($candidates === []) {
            return [];
        }

        usort(
            $candidates,
            fn (PromotionApplication $left, PromotionApplication $right): int => [
                $left->priority,
                -$left->discountAmount,
                $left->label,
            ] <=> [
                $right->priority,
                -$right->discountAmount,
                $right->label,
            ],
        );

        $exclusive = array_values(array_filter(
            $candidates,
            fn (PromotionApplication $candidate): bool => $candidate->isExclusive,
        ));

        if ($exclusive !== []) {
            return [$exclusive[0]];
        }

        $selectedByConflictKey = [];

        foreach ($candidates as $candidate) {
            if (! array_key_exists($candidate->conflictKey, $selectedByConflictKey)) {
                $selectedByConflictKey[$candidate->conflictKey] = $candidate;
            }
        }

        return array_values($selectedByConflictKey);
    }

    /**
     * @param  array<int, PromotionApplication>  $applications
     */
    public function benefitTypeFor(array $applications): ?BenefitType
    {
        if ($applications === []) {
            return null;
        }

        if (count($applications) > 1) {
            return BenefitType::MultiplePromos;
        }

        return $applications[0]->benefitType;
    }
}
