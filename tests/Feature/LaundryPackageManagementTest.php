<?php

namespace Tests\Feature;

use App\Models\LaundryPackage;
use App\Models\ServiceCategory;
use App\Models\ServiceType;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LaundryPackageManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_view_package_index(): void
    {
        $this->seed();
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('packages.index'));

        $response->assertOk();
        $response->assertSee('Daftar Paket');
    }

    public function test_laundry_package_can_be_created(): void
    {
        $this->seed();
        $user = User::factory()->create();
        $category = ServiceCategory::query()->where('slug', 'outlet')->firstOrFail();
        $type = ServiceType::query()->where('slug', 'cuci-komplit')->firstOrFail();
        $unit = Unit::query()->where('code', 'kg')->firstOrFail();

        $response = $this->actingAs($user)->post(route('packages.store'), [
            'service_category_id' => $category->id,
            'service_type_id' => $type->id,
            'unit_id' => $unit->id,
            'name' => '  Hemat   Malam  ',
            'price' => 7000,
            'duration_hours' => 36,
            'is_reward_eligible' => '1',
            'is_daily_promo_eligible' => '1',
            'is_shoes_promo_eligible' => '0',
            'is_active' => '1',
        ]);

        $package = LaundryPackage::query()->where('name', 'Hemat Malam')->firstOrFail();

        $response->assertRedirect(route('packages.edit', $package));
        $this->assertSame(7000, $package->price);
        $this->assertSame(2160, $package->duration_minutes);
        $this->assertTrue($package->is_reward_eligible);
        $this->assertTrue($package->is_daily_promo_eligible);
        $this->assertFalse($package->is_shoes_promo_eligible);
    }

    public function test_laundry_package_can_be_updated_and_deactivated(): void
    {
        $this->seed();
        $user = User::factory()->create();
        $package = LaundryPackage::query()->where('legacy_id', 6)->firstOrFail();
        $category = ServiceCategory::query()->where('slug', 'outlet')->firstOrFail();
        $type = ServiceType::query()->where('slug', 'setrika')->firstOrFail();
        $unit = Unit::query()->where('code', 'kg')->firstOrFail();

        $response = $this->actingAs($user)->put(route('packages.update', $package), [
            'service_category_id' => $category->id,
            'service_type_id' => $type->id,
            'unit_id' => $unit->id,
            'name' => 'Reguler Update',
            'price' => 6500,
            'duration_hours' => 48.5,
            'is_reward_eligible' => '0',
            'is_daily_promo_eligible' => '0',
            'is_shoes_promo_eligible' => '0',
            'is_active' => '0',
        ]);

        $response->assertRedirect(route('packages.edit', $package));
        $package->refresh();

        $this->assertSame('Reguler Update', $package->name);
        $this->assertSame(6500, $package->price);
        $this->assertSame(2910, $package->duration_minutes);
        $this->assertFalse($package->is_active);
        $this->assertFalse($package->is_daily_promo_eligible);
    }

    public function test_laundry_package_delete_uses_soft_delete(): void
    {
        $this->seed();
        $user = User::factory()->create();
        $package = LaundryPackage::query()->where('legacy_id', 6)->firstOrFail();

        $response = $this->actingAs($user)->delete(route('packages.destroy', $package));

        $response->assertRedirect(route('packages.index'));
        $this->assertSoftDeleted($package);
    }
}
