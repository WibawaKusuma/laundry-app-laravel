<?php

namespace Tests\Unit;

use App\Enums\BenefitType;
use App\Enums\PromotionType;
use App\Models\LaundryPackage;
use App\Services\Promotions\Data\PromotionEvaluationOptions;
use App\Services\Promotions\Data\PromotionLineItem;
use App\Services\Promotions\PromotionEvaluator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PromotionEvaluatorTest extends TestCase
{
    use RefreshDatabase;

    public function test_daily_promo_is_not_applied_below_threshold(): void
    {
        $this->seed();

        $regular = $this->packageByLegacyId(6);
        $result = $this->evaluator()->evaluate([
            PromotionLineItem::fromLaundryPackage($regular, '6.999'),
        ]);

        $this->assertSame(0, $result->discountTotal);
        $this->assertSame($result->subtotalNormal, $result->grandTotal);
        $this->assertSame([], $result->applications);
    }

    public function test_daily_promo_applies_on_multiples(): void
    {
        $this->seed();

        $regular = $this->packageByLegacyId(6);
        $result = $this->evaluator()->evaluate([
            PromotionLineItem::fromLaundryPackage($regular, '14.000'),
        ]);

        $this->assertSame(84000, $result->subtotalNormal);
        $this->assertSame(12000, $result->discountTotal);
        $this->assertSame(72000, $result->grandTotal);
        $this->assertSame(BenefitType::PromoDaily, $result->benefitType);
        $this->assertCount(1, $result->applications);
        $this->assertSame(PromotionType::DailyLaundry, $result->applications[0]->type);
        $this->assertSame('2.000', $result->applications[0]->freeQty);
    }

    public function test_member_reward_overrides_regular_promos(): void
    {
        $this->seed();

        $regular = $this->packageByLegacyId(6);
        $result = $this->evaluator()->evaluate(
            [PromotionLineItem::fromLaundryPackage($regular, '14.000')],
            new PromotionEvaluationOptions(redeemMemberReward: true),
        );

        $this->assertSame(84000, $result->subtotalNormal);
        $this->assertSame(18000, $result->discountTotal);
        $this->assertSame(66000, $result->grandTotal);
        $this->assertSame(BenefitType::RewardMember, $result->benefitType);
        $this->assertCount(1, $result->applications);
        $this->assertSame(PromotionType::RewardMember, $result->applications[0]->type);
    }

    public function test_daily_and_shoes_promos_can_stack_when_targets_do_not_conflict(): void
    {
        $this->seed();

        $regular = $this->packageByLegacyId(6);
        $whiteSneakers = $this->packageByLegacyId(37);
        $result = $this->evaluator()->evaluate([
            PromotionLineItem::fromLaundryPackage($regular, '7.000'),
            PromotionLineItem::fromLaundryPackage($whiteSneakers, '5.000'),
        ]);

        $this->assertSame(167000, $result->subtotalNormal);
        $this->assertSame(31000, $result->discountTotal);
        $this->assertSame(136000, $result->grandTotal);
        $this->assertSame(BenefitType::MultiplePromos, $result->benefitType);
        $this->assertCount(2, $result->applications);
        $this->assertSame(
            [PromotionType::DailyLaundry, PromotionType::Shoes],
            array_map(fn ($application): PromotionType => $application->type, $result->applications),
        );
    }

    private function evaluator(): PromotionEvaluator
    {
        return app(PromotionEvaluator::class);
    }

    private function packageByLegacyId(int $legacyId): LaundryPackage
    {
        return LaundryPackage::query()
            ->with(['category', 'serviceType', 'unit'])
            ->where('legacy_id', $legacyId)
            ->firstOrFail();
    }
}
