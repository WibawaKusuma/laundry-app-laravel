<?php

namespace App\Actions\Central;

use App\Models\Tenant;
use App\Support\PlanRegistry;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class ProvisionTenantAction
{
    /**
     * Provision brand laundry baru (Auto-Create PostgreSQL DB, Migrations & Seeder).
     */
    public function execute(array $data): Tenant
    {
        $planMeta = PlanRegistry::forCode($data['plan'] ?? 'starter');
        $maxBranches = (int) ($planMeta['max_branches'] ?? 1);

        $duration = $data['duration'] ?? '1_month';
        $expiresAt = match ($duration) {
            'trial_14' => now()->addDays(14),
            '3_months' => now()->addMonths(3),
            '6_months' => now()->addMonths(6),
            '12_months' => now()->addYear(),
            default => now()->addMonth(),
        };

        $tenant = Tenant::create([
            'id' => strtolower(trim($data['slug'])),
            'name' => trim($data['brand_name']),
            'plan' => $planMeta['code'],
            'max_branches' => $maxBranches,
            'is_active' => true,
            'subscription_expires_at' => $expiresAt,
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