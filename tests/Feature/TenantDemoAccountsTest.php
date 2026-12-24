<?php

namespace Tests\Feature;

use App\Models\Tenant;
use Database\Seeders\TenantDatabaseSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Stancl\Tenancy\Contracts\Tenant as TenantContract;
use Tests\TestCase;

/**
 * Berjalan di SQLite memori dengan skema minimal, tanpa menyentuh database tenant.
 */
class TenantDemoAccountsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('sqlite', DB::getDriverName());

        // Dump sistem lama hanya bisa diimpor ke PostgreSQL.
        if (file_exists(base_path('database-sistem-awal/islx3544_islaundry_darmasaba.sql'))) {
            $this->markTestSkipped('Dump sistem lama ada di komputer ini.');
        }

        $this->table('branches', ['name', 'slug', 'phone', 'address', 'is_active']);
        $this->table('configs', ['key', 'value']);
        $this->table('users', ['branch_id', 'name', 'username', 'password', 'role', 'pin', 'is_active']);
        $this->table('modules', ['code', 'name', 'description', 'group', 'icon', 'sort_order']);
        $this->table('user_permissions', ['user_id', 'module_code']);
    }

    public function test_new_brand_gets_no_demo_accounts(): void
    {
        $this->seedTenant('rahpolaundry');

        $this->assertSame(0, DB::table('users')->count());
        $this->assertSame(1, DB::table('branches')->count());
        $this->assertGreaterThan(0, DB::table('modules')->count());
    }

    public function test_sample_tenant_keeps_demo_accounts_locally(): void
    {
        $this->seedTenant('islaundry');

        $this->assertSame(['admin', 'kasir', 'owner'], DB::table('users')->orderBy('username')->pluck('username')->all());
    }

    public function test_reseeding_in_production_does_not_reset_accounts(): void
    {
        DB::table('users')->insert(['username' => 'owner', 'password' => 'rahasia', 'role' => 'owner']);
        $this->app['env'] = 'production';

        $this->seedTenant('islaundry');

        $this->assertSame(['rahasia'], DB::table('users')->pluck('password')->all());
    }

    private function seedTenant(string $id): void
    {
        $this->app->instance(TenantContract::class, new Tenant(['id' => $id]));
        (new TenantDatabaseSeeder)->run();
    }

    private function table(string $name, array $columns): void
    {
        Schema::create($name, function ($table) use ($columns) {
            $table->id();
            foreach ($columns as $column) {
                $table->string($column)->nullable();
            }
            $table->timestamps();
        });
    }
}
