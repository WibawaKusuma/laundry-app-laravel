<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_view_customer_index(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('customers.index'));

        $response->assertOk();
        $response->assertSee('Daftar Pelanggan');
    }

    public function test_customer_can_be_created_with_normalized_fields(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('customers.store'), [
            'name' => '  Kadek   Laundry  ',
            'phone' => '0812-3456-7890',
            'address' => 'Darmasaba',
            'points_balance' => 2,
            'is_active' => '1',
        ]);

        $customer = Customer::query()->firstOrFail();

        $response->assertRedirect(route('customers.edit', $customer));
        $this->assertSame('Kadek Laundry', $customer->name);
        $this->assertSame('kadek laundry', $customer->normalized_name);
        $this->assertSame('6281234567890', $customer->normalized_phone);
        $this->assertTrue($customer->is_active);
    }

    public function test_customer_phone_must_be_unique_after_normalization(): void
    {
        $user = User::factory()->create();
        Customer::query()->create([
            'name' => 'Pelanggan Lama',
            'normalized_name' => 'pelanggan lama',
            'phone' => '081234567890',
            'normalized_phone' => '6281234567890',
            'is_active' => true,
        ]);

        $response = $this->actingAs($user)->post(route('customers.store'), [
            'name' => 'Pelanggan Baru',
            'phone' => '+62 812 3456 7890',
            'points_balance' => 0,
            'is_active' => '1',
        ]);

        $response->assertSessionHasErrors('normalized_phone');
        $this->assertSame(1, Customer::query()->count());
    }

    public function test_customer_can_be_updated_and_deactivated(): void
    {
        $user = User::factory()->create();
        $customer = Customer::query()->create([
            'name' => 'Pelanggan Lama',
            'normalized_name' => 'pelanggan lama',
            'phone' => '081234567890',
            'normalized_phone' => '6281234567890',
            'is_active' => true,
            'points_balance' => 1,
        ]);

        $response = $this->actingAs($user)->put(route('customers.update', $customer), [
            'name' => 'Pelanggan Update',
            'phone' => '081234567891',
            'points_balance' => 5,
        ]);

        $response->assertRedirect(route('customers.edit', $customer));
        $customer->refresh();

        $this->assertSame('Pelanggan Update', $customer->name);
        $this->assertSame('6281234567891', $customer->normalized_phone);
        $this->assertSame(5, $customer->points_balance);
        $this->assertFalse($customer->is_active);
    }

    public function test_customer_delete_uses_soft_delete(): void
    {
        $user = User::factory()->create();
        $customer = Customer::query()->create([
            'name' => 'Pelanggan Hapus',
            'normalized_name' => 'pelanggan hapus',
            'is_active' => true,
        ]);

        $response = $this->actingAs($user)->delete(route('customers.destroy', $customer));

        $response->assertRedirect(route('customers.index'));
        $this->assertSoftDeleted($customer);
    }
}
