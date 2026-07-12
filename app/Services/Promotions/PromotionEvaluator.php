<?php

namespace App\Services\Promotions;

use App\Enums\BenefitType;
use App\Enums\PromotionType;
use App\Models\PromotionRule;
use App\Services\Promotions\Data\PromotionApplication;
use App\Services\Promotions\Data\PromotionEvaluationOptions;
use App\Services\Promotions\Data\PromotionEvaluationResult;
use App\Services\Promotions\Data\PromotionLineItem;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class PromotionEvaluator
{
    public function __construct(
        private readonly PromotionConflictResolver $conflictResolver = new PromotionConflictResolver,
    ) {}

    /**
     * @param  iterable<int, PromotionLineItem>  $items
     */
    public function evaluate(
        iterable $items,
        ?PromotionEvaluationOptions $options = null,
        ?Carbon $at = null,
    ): PromotionEvaluationResult {
        $options ??= new PromotionEvaluationOptions;
        $at ??= now();
        $items = collect($items)->values();
        $subtotalNormal = (int) $items->sum('subtotal');

        $candidates = [];

        if ($options->redeemMemberReward) {
            $reward = $this->buildMemberRewardCandidate($items, $options);

            if ($reward !== null) {
                $candidates[] = $reward;
            }
        }

        foreach ($this->activeRules($at) as $rule) {
            $candidate = $this->buildRuleCandidate($rule, $items);

            if ($candidate !== null) {
                $candidates[] = $candidate;
            }
        }

        $applications = $this->conflictResolver->resolve($candidates);
        $discountTotal = min((int) array_sum(array_map(
            fn (PromotionApplication $application): int => $application->discountAmount,
            $applications,
        )), $subtotalNormal);

        $grandTotal = max(0, $subtotalNormal - $discountTotal);

        return new PromotionEvaluationResult(
            subtotalNormal: $subtotalNormal,
            discountTotal: $discountTotal,
            grandTotal: $grandTotal,
            benefitType: $this->conflictResolver->benefitTypeFor($applications),
            benefitDescription: $this->benefitDescriptionFor($applications),
            applications: $applications,
            candidates: $candidates,
        );
    }

    /**
     * @return Collection<int, PromotionRule>
     */
    private function activeRules(Carbon $at): Collection
    {
        return PromotionRule::query()
            ->where('is_active', true)
            ->where(function ($query) use ($at): void {
                $query->whereNull('starts_at')->orWhere('starts_at', '<=', $at);
            })
            ->where(function ($query) use ($at): void {
                $query->whereNull('ends_at')->orWhere('ends_at', '>=', $at);
            })
            ->orderBy('priority')
            ->orderBy('id')
            ->get();
    }

    /**
     * @param  Collection<int, PromotionLineItem>  $items
     */
    private function buildMemberRewardCandidate(Collection $items, PromotionEvaluationOptions $options): ?PromotionApplication
    {
        $eligibleItems = $items
            ->filter(fn (PromotionLineItem $item): bool => $item->isRewardEligible)
            ->filter(fn (PromotionLineItem $item): bool => $item->unitCode === $options->memberRewardUnitCode)
            ->values();

        $eligibleQtyMills = $this->sumQtyMills($eligibleItems);
        $freeQtyMills = min($eligibleQtyMills, $this->qtyToMills($options->memberRewardFreeQty));

        if ($freeQtyMills <= 0) {
            return null;
        }

        $detail = $this->discountForCheapestEligibleQty($eligibleItems, $freeQtyMills);

        return PromotionApplication::memberReward(
            label: $options->memberRewardLabel,
            eligibleQty: $this->millsToQty($eligibleQtyMills),
            freeQty: $this->millsToQty($freeQtyMills),
            unitCode: $options->memberRewardUnitCode,
            discountAmount: $detail['discount_amount'],
            calculationDetail: $detail,
        );
    }

    /**
     * @param  Collection<int, PromotionLineItem>  $items
     */
    private function buildRuleCandidate(PromotionRule $rule, Collection $items): ?PromotionApplication
    {
        $eligibleItems = $items
            ->filter(fn (PromotionLineItem $item): bool => $this->itemMatchesRule($item, $rule))
            ->values();

        $eligibleQtyMills = $this->sumQtyMills($eligibleItems);
        $minQtyMills = $this->qtyToMills($rule->min_qty);

        if ($eligibleQtyMills <= 0 || ($minQtyMills > 0 && $eligibleQtyMills < $minQtyMills)) {
            return null;
        }

        $baseFreeQtyMills = $this->qtyToMills($rule->free_qty);
        $freeQtyMills = $this->freeQtyFor($eligibleQtyMills, $minQtyMills, $baseFreeQtyMills, $rule->conditions ?? []);

        if ($freeQtyMills <= 0) {
            return null;
        }

        $freeQtyMills = min($eligibleQtyMills, $freeQtyMills);
        $detail = $this->discountForCheapestEligibleQty($eligibleItems, $freeQtyMills);

        return PromotionApplication::fromRule(
            rule: $rule,
            benefitType: $this->benefitTypeFor($rule->type),
            eligibleQty: $this->millsToQty($eligibleQtyMills),
            freeQty: $this->millsToQty($freeQtyMills),
            discountAmount: $detail['discount_amount'],
            conflictKey: $this->conflictKeyFor($rule),
            isExclusive: $this->isExclusive($rule),
            calculationDetail: $detail,
        );
    }

    private function itemMatchesRule(PromotionLineItem $item, PromotionRule $rule): bool
    {
        if ($rule->unit_code !== null && $item->unitCode !== $rule->unit_code) {
            return false;
        }

        if ($rule->type === PromotionType::DailyLaundry && ! $item->isDailyPromoEligible) {
            return false;
        }

        if ($rule->type === PromotionType::Shoes && ! $item->isShoesPromoEligible) {
            return false;
        }

        $conditions = $rule->conditions ?? [];

        if (! $this->matchesListCondition($item->serviceTypeSlug, $conditions['service_type_slugs'] ?? null)) {
            return false;
        }

        if (! $this->matchesListCondition($item->categorySlug, $conditions['category_slugs'] ?? null)) {
            return false;
        }

        if (! $this->matchesListCondition($item->unitCode, $conditions['unit_codes'] ?? null)) {
            return false;
        }

        $contains = $conditions['package_name_contains'] ?? null;

        if (is_array($contains) && $contains !== []) {
            $packageName = mb_strtolower($item->packageName);
            $hasMatch = collect($contains)->contains(
                fn (string $needle): bool => str_contains($packageName, mb_strtolower($needle)),
            );

            if (! $hasMatch) {
                return false;
            }
        }

        return true;
    }

    private function matchesListCondition(?string $value, mixed $allowedValues): bool
    {
        if (! is_array($allowedValues) || $allowedValues === []) {
            return true;
        }

        return $value !== null && in_array($value, $allowedValues, true);
    }

    /**
     * @param  array<string, mixed>  $conditions
     */
    private function freeQtyFor(int $eligibleQtyMills, int $minQtyMills, int $baseFreeQtyMills, array $conditions): int
    {
        if ($baseFreeQtyMills <= 0) {
            return 0;
        }

        if (($conditions['multiples'] ?? false) === true && $minQtyMills > 0) {
            return intdiv($eligibleQtyMills, $minQtyMills) * $baseFreeQtyMills;
        }

        return $baseFreeQtyMills;
    }

    /**
     * @param  Collection<int, PromotionLineItem>  $items
     * @return array{discount_amount: int, allocations: array<int, array<string, mixed>>}
     */
    private function discountForCheapestEligibleQty(Collection $items, int $freeQtyMills): array
    {
        $remainingMills = $freeQtyMills;
        $discountAmount = 0;
        $allocations = [];

        $sortedItems = $items
            ->sortBy([
                fn (PromotionLineItem $item): int => $item->unitPrice,
                fn (PromotionLineItem $item): string => $item->packageName,
            ])
            ->values();

        foreach ($sortedItems as $item) {
            if ($remainingMills <= 0) {
                break;
            }

            $allocMills = min($this->qtyToMills($item->qty), $remainingMills);
            $allocDiscount = (int) round($item->unitPrice * ($allocMills / 1000));
            $discountAmount += $allocDiscount;
            $remainingMills -= $allocMills;

            $allocations[] = [
                'laundry_package_id' => $item->laundryPackageId,
                'package_name' => $item->packageName,
                'unit_price' => $item->unitPrice,
                'free_qty' => $this->millsToQty($allocMills),
                'discount_amount' => $allocDiscount,
            ];
        }

        return [
            'discount_amount' => $discountAmount,
            'allocations' => $allocations,
        ];
    }

    /**
     * @param  Collection<int, PromotionLineItem>  $items
     */
    private function sumQtyMills(Collection $items): int
    {
        return (int) $items->sum(fn (PromotionLineItem $item): int => $this->qtyToMills($item->qty));
    }

    private function qtyToMills(string|float|int|null $qty): int
    {
        return (int) round((float) ($qty ?? 0) * 1000);
    }

    private function millsToQty(int $mills): string
    {
        return number_format($mills / 1000, 3, '.', '');
    }

    private function benefitTypeFor(PromotionType $type): BenefitType
    {
        return match ($type) {
            PromotionType::RewardMember => BenefitType::RewardMember,
            PromotionType::Opening => BenefitType::PromoOpening,
            PromotionType::DailyLaundry => BenefitType::PromoDaily,
            PromotionType::Shoes => BenefitType::PromoSepatu,
        };
    }

    private function conflictKeyFor(PromotionRule $rule): string
    {
        return implode(':', [
            'promo',
            $rule->type->value,
            $rule->unit_code ?? 'any',
        ]);
    }

    private function isExclusive(PromotionRule $rule): bool
    {
        $conditions = $rule->conditions ?? [];

        if (array_key_exists('exclusive', $conditions)) {
            return (bool) $conditions['exclusive'];
        }

        return $rule->type === PromotionType::Opening;
    }

    /**
     * @param  array<int, PromotionApplication>  $applications
     */
    private function benefitDescriptionFor(array $applications): ?string
    {
        if ($applications === []) {
            return null;
        }

        return collect($applications)
            ->map(fn (PromotionApplication $application): string => $application->label)
            ->implode(' + ');
    }
}
