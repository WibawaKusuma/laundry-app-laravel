<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_user_index(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin->value]);

        $this->actingAs($admin)
            ->get(route('users.index'))
            ->assertOk()
            ->assertSee('Daftar Karyawan');
    }

    public function test_non_admin_cannot_access_user_management(): void
    {
        $kasir = User::factory()->create(['role' => UserRole::Kasir->value]);

        $this->actingAs($kasir)
            ->get(route('users.index'))
            ->assertForbidden();
    }

    public function test_admin_can_create_user(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin->value]);

        $response = $this->actingAs($admin)->post(route('users.store'), [
            'name' => '  Staff   Produksi ',
            'username' => 'produksi1',
            'email' => 'produksi@example.test',
            'role' => UserRole::Produksi->value,
            'password' => 'password123',
            'is_active' => '1',
        ]);

        $staff = User::query()->where('username', 'produksi1')->firstOrFail();

        $response->assertRedirect(route('users.edit', $staff));
        $this->assertSame('Staff Produksi', $staff->name);
        $this->assertSame(UserRole::Produksi->value, $staff->role);
        $this->assertTrue(Hash::check('password123', $staff->password));
    }

    public function test_admin_can_update_user_without_changing_password(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin->value]);
        $staff = User::factory()->create([
            'username' => 'kasir1',
            'role' => UserRole::Kasir->value,
            'password' => 'oldpassword',
        ]);
        $oldPassword = $staff->password;

        $this->actingAs($admin)
            ->put(route('users.update', $staff), [
                'name' => 'Kasir Update',
                'username' => 'kasir-update',
                'email' => '',
                'role' => UserRole::Finance->value,
                'password' => '',
                'is_active' => '0',
            ])
            ->assertRedirect(route('users.edit', $staff));

        $staff->refresh();

        $this->assertSame('Kasir Update', $staff->name);
        $this->assertSame('kasir-update', $staff->username);
        $this->assertSame(UserRole::Finance->value, $staff->role);
        $this->assertFalse($staff->is_active);
        $this->assertSame($oldPassword, $staff->password);
    }

    public function test_admin_cannot_delete_own_account(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin->value]);

        $this->actingAs($admin)
            ->delete(route('users.destroy', $admin))
            ->assertRedirect(route('users.edit', $admin))
            ->assertSessionHasErrors('user');

        $this->assertDatabaseHas('users', ['id' => $admin->id]);
    }
}
