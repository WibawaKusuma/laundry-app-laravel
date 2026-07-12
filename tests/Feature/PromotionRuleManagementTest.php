<?php

namespace Tests\Feature;

use App\Enums\PromotionType;
use App\Enums\UserRole;
use App\Models\PromotionRule;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PromotionRuleManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_promotion_rules(): void
    {
        $this->seed();
        $admin = User::factory()->create(['role' => UserRole::Admin->value]);

        $this->actingAs($admin)
            ->get(route('promotions.index'))
            ->assertOk()
            ->assertSee('Aturan Promo');
    }

    public function test_non_admin_cannot_access_promotion_rules(): void
    {
        $this->seed();
        $kasir = User::factory()->create(['role' => UserRole::Kasir->value]);

        $this->actingAs($kasir)
            ->get(route('promotions.index'))
            ->assertForbidden();
    }

    public function test_admin_can_update_promotion_rule(): void
    {
        $this->seed();
        $admin = User::factory()->create(['role' => UserRole::Admin->value]);
        $rule = PromotionRule::query()->where('type', PromotionType::DailyLaundry)->firstOrFail();

        $this->actingAs($admin)
            ->put(route('promotions.update', $rule), [
                'type' => PromotionType::DailyLaundry->value,
                'name' => 'Promo Daily Update',
                'label' => 'Promo Daily Update Label',
                'is_active' => '1',
                'priority' => 25,
                'min_qty' => '8',
                'free_qty' => '1',
                'unit_code' => 'kg',
                'conditions' => json_encode([
                    'unit_codes' => ['kg'],
                    'multiples' => true,
                ]),
            ])
            ->assertRedirect(route('promotions.edit', $rule));

        $rule->refresh();

        $this->assertSame('Promo Daily Update', $rule->name);
        $this->assertSame(25, $rule->priority);
        $this->assertSame('8.000', $rule->min_qty);
        $this->assertSame(['kg'], $rule->conditions['unit_codes']);
    }

    public function test_promotion_rule_conditions_must_be_valid_json(): void
    {
        $this->seed();
        $admin = User::factory()->create(['role' => UserRole::Admin->value]);
        $rule = PromotionRule::query()->where('type', PromotionType::DailyLaundry)->firstOrFail();

        $this->actingAs($admin)
            ->put(route('promotions.update', $rule), [
                'type' => PromotionType::DailyLaundry->value,
                'name' => 'Promo Daily',
                'label' => 'Promo Daily',
                'is_active' => '1',
                'priority' => 30,
                'min_qty' => '7',
                'free_qty' => '1',
                'unit_code' => 'kg',
                'conditions' => '{invalid',
            ])
            ->assertSessionHasErrors('conditions');
    }
}
