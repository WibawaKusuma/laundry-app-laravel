<?php

namespace Database\Seeders;

use App\Models\LaundryPackage;
use App\Models\PaymentMethod;
use App\Models\ServiceCategory;
use App\Models\ServiceType;
use App\Models\Unit;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class LaundryMasterSeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['legacy_id' => 1, 'name' => 'Antar Jemput'],
            ['legacy_id' => 2, 'name' => 'Outlet'],
            ['legacy_id' => 3, 'name' => 'Satuan Khusus'],
            ['legacy_id' => 4, 'name' => 'Pakaian Bayi'],
        ];

        foreach ($categories as $index => $category) {
            ServiceCategory::query()->updateOrCreate(
                ['slug' => Str::slug($category['name'])],
                [
                    'legacy_id' => $category['legacy_id'],
                    'name' => $category['name'],
                    'slug' => Str::slug($category['name']),
                    'sort_order' => $index + 1,
                    'is_active' => true,
                ],
            );
        }

        $types = [
            ['legacy_id' => 1, 'name' => 'Cuci Komplit'],
            ['legacy_id' => 2, 'name' => 'Cuci Lipat'],
            ['legacy_id' => 3, 'name' => 'Setrika'],
        ];

        foreach ($types as $index => $type) {
            ServiceType::query()->updateOrCreate(
                ['slug' => Str::slug($type['name'])],
                [
                    'legacy_id' => $type['legacy_id'],
                    'name' => $type['name'],
                    'slug' => Str::slug($type['name']),
                    'sort_order' => $index + 1,
                    'is_active' => true,
                ],
            );
        }

        $units = [
            ['legacy_id' => 1, 'name' => 'kg', 'code' => 'kg', 'decimal_places' => 3],
            ['legacy_id' => 2, 'name' => 'pcs', 'code' => 'pcs', 'decimal_places' => 0],
            ['legacy_id' => 3, 'name' => 'set', 'code' => 'set', 'decimal_places' => 0],
            ['legacy_id' => 4, 'name' => 'pasang', 'code' => 'pasang', 'decimal_places' => 0],
            ['legacy_id' => 5, 'name' => 'meter', 'code' => 'meter', 'decimal_places' => 2],
            ['legacy_id' => 6, 'name' => 'unit', 'code' => 'unit', 'decimal_places' => 0],
        ];

        foreach ($units as $index => $unit) {
            Unit::query()->updateOrCreate(
                ['code' => $unit['code']],
                [
                    'legacy_id' => $unit['legacy_id'],
                    'name' => $unit['name'],
                    'decimal_places' => $unit['decimal_places'],
                    'sort_order' => $index + 1,
                    'is_active' => true,
                ],
            );
        }

        $paymentMethods = [
            ['legacy_id' => 1, 'name' => 'Tunai', 'code' => 'tunai'],
            ['legacy_id' => 2, 'name' => 'QRIS', 'code' => 'qris'],
            ['legacy_id' => 3, 'name' => 'Transfer', 'code' => 'transfer'],
        ];

        foreach ($paymentMethods as $index => $method) {
            PaymentMethod::query()->updateOrCreate(
                ['code' => $method['code']],
                [
                    'legacy_id' => $method['legacy_id'],
                    'name' => $method['name'],
                    'sort_order' => $index + 1,
                    'is_active' => true,
                ],
            );
        }

        $this->seedCorePackages();
    }

    private function seedCorePackages(): void
    {
        $categoryOutlet = ServiceCategory::query()->where('slug', 'outlet')->firstOrFail();
        $categorySpecial = ServiceCategory::query()->where('slug', 'satuan-khusus')->firstOrFail();
        $typeComplete = ServiceType::query()->where('slug', 'cuci-komplit')->firstOrFail();
        $typeFold = ServiceType::query()->where('slug', 'cuci-lipat')->firstOrFail();
        $typeIron = ServiceType::query()->where('slug', 'setrika')->firstOrFail();
        $kg = Unit::query()->where('code', 'kg')->firstOrFail();
        $pcs = Unit::query()->where('code', 'pcs')->firstOrFail();
        $pair = Unit::query()->where('code', 'pasang')->firstOrFail();

        $packages = [
            ['legacy_id' => 3, 'category' => $categoryOutlet, 'type' => $typeComplete, 'unit' => $kg, 'name' => 'Express', 'price' => 12000, 'duration_minutes' => 240, 'reward' => false, 'daily' => true, 'shoes' => false],
            ['legacy_id' => 4, 'category' => $categoryOutlet, 'type' => $typeComplete, 'unit' => $kg, 'name' => 'Satu hari', 'price' => 10000, 'duration_minutes' => 1440, 'reward' => true, 'daily' => true, 'shoes' => false],
            ['legacy_id' => 6, 'category' => $categoryOutlet, 'type' => $typeComplete, 'unit' => $kg, 'name' => 'Reguler', 'price' => 6000, 'duration_minutes' => 2880, 'reward' => true, 'daily' => true, 'shoes' => false],
            ['legacy_id' => 8, 'category' => $categoryOutlet, 'type' => $typeFold, 'unit' => $kg, 'name' => 'Satu hari', 'price' => 8000, 'duration_minutes' => 1440, 'reward' => false, 'daily' => false, 'shoes' => false],
            ['legacy_id' => 12, 'category' => $categoryOutlet, 'type' => $typeIron, 'unit' => $kg, 'name' => 'Reguler', 'price' => 5000, 'duration_minutes' => 2880, 'reward' => false, 'daily' => false, 'shoes' => false],
            ['legacy_id' => 22, 'category' => $categorySpecial, 'type' => $typeComplete, 'unit' => $pcs, 'name' => 'Bed cover uk. 120', 'price' => 15000, 'duration_minutes' => 2880, 'reward' => false, 'daily' => false, 'shoes' => false],
            ['legacy_id' => 35, 'category' => $categorySpecial, 'type' => $typeComplete, 'unit' => $pair, 'name' => 'Sepatu fast clean', 'price' => 45000, 'duration_minutes' => 2880, 'reward' => false, 'daily' => false, 'shoes' => true],
            ['legacy_id' => 36, 'category' => $categorySpecial, 'type' => $typeComplete, 'unit' => $pair, 'name' => 'Sepatu wet clean', 'price' => 30000, 'duration_minutes' => 5760, 'reward' => false, 'daily' => false, 'shoes' => true],
            ['legacy_id' => 37, 'category' => $categorySpecial, 'type' => $typeComplete, 'unit' => $pair, 'name' => 'Sepatu sneaker putih', 'price' => 25000, 'duration_minutes' => 5760, 'reward' => false, 'daily' => false, 'shoes' => true],
        ];

        foreach ($packages as $package) {
            LaundryPackage::query()->updateOrCreate(
                ['legacy_id' => $package['legacy_id']],
                [
                    'service_category_id' => $package['category']->id,
                    'service_type_id' => $package['type']->id,
                    'unit_id' => $package['unit']->id,
                    'name' => $package['name'],
                    'price' => $package['price'],
                    'duration_minutes' => $package['duration_minutes'],
                    'is_reward_eligible' => $package['reward'],
                    'is_daily_promo_eligible' => $package['daily'],
                    'is_shoes_promo_eligible' => $package['shoes'],
                    'is_active' => true,
                ],
            );
        }
    }
}
