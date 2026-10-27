<?php

namespace App\Actions\Central;

use App\Models\Tenant;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class ProvisionTenantAction
{
    /**
     * Provision brand laundry baru (Auto-Create PostgreSQL DB, Migrations & Seeder).
     */
    public function execute(array $data): Tenant
    {
        $maxBranches = match ($data['plan']) {
            'enterprise' => 9999,
            'bisnis' => 3,
            default => 1,
        };

        $tenant = Tenant::create([
            'id' => strtolower(trim($data['slug'])),
            'name' => trim($data['brand_name']),
            'plan' => $data['plan'],
            'max_branches' => $maxBranches,
            'is_active' => true,
            'subscription_expires_at' => now()->addMonth(),
        ]);

        $tenant->domains()->create(['domain' => strtolower(trim($data['domain']))]);

        $tenant->run(function () use ($data) {
            DB::table('configs')->where('key', 'company_name')->update(['value' => trim($data['brand_name'])]);
            DB::table('users')->updateOrInsert(
                ['username' => strtolower(trim($data['owner_username']))],
                [
                    'branch_id' => null,
                    'name' => trim($data['owner_name']),
                    'password' => Hash::make($data['owner_password']),
                    'role' => 'owner',
                    'pin' => '9999',
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );
        });

        return $tenant;
    }
}