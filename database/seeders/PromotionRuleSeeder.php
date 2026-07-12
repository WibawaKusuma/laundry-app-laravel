<?php

namespace Database\Seeders;

use App\Enums\PromotionType;
use App\Models\PromotionRule;
use Illuminate\Database\Seeder;

class PromotionRuleSeeder extends Seeder
{
    public function run(): void
    {
        $rules = [
            [
                'type' => PromotionType::Opening,
                'name' => 'Promo Opening',
                'label' => 'Promo Opening Gratis Cuci 3 Kg',
                'is_active' => false,
                'priority' => 20,
                'min_qty' => 0,
                'free_qty' => 3,
                'unit_code' => 'kg',
                'conditions' => [
                    'service_type_slugs' => ['cuci-komplit'],
                    'unit_codes' => ['kg'],
                ],
            ],
            [
                'type' => PromotionType::DailyLaundry,
                'name' => 'Promo Daily Laundry',
                'label' => 'Promo Daily Minimal 7 Kg Gratis 1 Kg',
                'is_active' => true,
                'priority' => 30,
                'min_qty' => 7,
                'free_qty' => 1,
                'unit_code' => 'kg',
                'conditions' => [
                    'service_type_slugs' => ['cuci-komplit'],
                    'unit_codes' => ['kg'],
                    'multiples' => true,
                ],
            ],
            [
                'type' => PromotionType::Shoes,
                'name' => 'Promo Sepatu',
                'label' => 'Promo Sepatu 5 Pasang Gratis 1 Pasang',
                'is_active' => true,
                'priority' => 40,
                'min_qty' => 5,
                'free_qty' => 1,
                'unit_code' => 'pasang',
                'conditions' => [
                    'category_slugs' => ['satuan-khusus'],
                    'unit_codes' => ['pasang'],
                    'package_name_contains' => ['sepatu'],
                    'multiples' => true,
                    'discount_strategy' => 'cheapest_eligible',
                ],
            ],
        ];

        foreach ($rules as $rule) {
            PromotionRule::query()->updateOrCreate(
                ['type' => $rule['type']],
                $rule,
            );
        }
    }
}
