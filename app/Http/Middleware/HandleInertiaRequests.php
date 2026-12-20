<?php

namespace App\Http\Middleware;

use App\Models\CentralUser;
use App\Models\User;
use App\Support\PlanRegistry;
use App\Support\TenantFeature;
use Illuminate\Http\Request;
use Inertia\Middleware;
use Illuminate\Support\Facades\DB;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that is loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $tenantData = null;
        $tenantConfigs = [];
        $activeBranch = null;
        $availableBranches = [];
        $user = $request->user();

        $isTenantUser = $user instanceof User;
        $isCentralUser = $user instanceof CentralUser;

        if (function_exists('tenant') && tenant()) {
            $tenantData = [
                'id' => tenant('id'),
                'brand_name' => tenant('name') ?: tenant('id'),
                'package_plan' => tenant('plan') ?: 'starter',
                'max_branches' => (int) (tenant('max_branches') ?: 1),
            ];

            $tenantConfigs = TenantFeature::configs();

            try {
                $allBranches = TenantFeature::branches();

                $availableBranches = ($isTenantUser && !$user->isOwner() && $user->branch_id)
                    ? $allBranches->where('id', $user->branch_id)->values()
                    : $allBranches;

                // Determine active branch
                if ($isTenantUser && !$user->isOwner() && $user->branch_id) {
                    $activeBranch = $availableBranches->firstWhere('id', $user->branch_id);
                } else {
                    $sessionBranchId = session('active_branch_id');
                    if ($sessionBranchId) {
                        $activeBranch = $availableBranches->firstWhere('id', (int) $sessionBranchId);
                    }
                    if (!$activeBranch) {
                        $activeBranch = $availableBranches->first();
                        if ($activeBranch) {
                            session(['active_branch_id' => $activeBranch->id]);
                        }
                    }
                }
            } catch (\Throwable $e) {
                $activeBranch = null;
                $availableBranches = collect();
            }
        }

        // Shared Auth Data
        if ($isTenantUser) {
            $userPerms = $user->getPermissionCodes();
            $authPayload = [
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'username' => $user->username,
                    'role' => $user->role,
                    'branch_id' => $user->branch_id,
                    'branch_name' => $activeBranch?->name,
                    'permissions' => $userPerms,
                ],
                'can' => [
                    'manage_branches' => $user->isOwner() || in_array('branches', $userPerms, true),
                    'manage_staff' => $user->isOwner() || in_array('staff', $userPerms, true),
                    'access_pos' => $user->isOwner() || in_array('pos', $userPerms, true),
                    'access_orders' => $user->isOwner() || in_array('orders', $userPerms, true),
                    'access_reports' => $user->isOwner() || in_array('reports', $userPerms, true),
                    'access_expenses' => $user->isOwner() || in_array('expenses', $userPerms, true),
                    'access_shifts' => $user->isOwner() || in_array('shifts', $userPerms, true),
                    'access_customers' => $user->isOwner() || in_array('customers', $userPerms, true),
                    'access_packages' => $user->isOwner() || in_array('packages', $userPerms, true),
                    'access_settings' => $user->isOwner() || in_array('settings', $userPerms, true),
                ],
            ];
        } elseif ($isCentralUser) {
            $authPayload = [
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'username' => $user->email,
                    'email' => $user->email,
                    'role' => 'superadmin',
                    'branch_id' => null,
                    'branch_name' => 'Central HQ',
                ],
                'can' => [
                    'manage_branches' => true,
                    'manage_staff' => true,
                    'access_pos' => true,
                    'access_orders' => true,
                    'access_reports' => true,
                    'access_expenses' => true,
                ],
            ];
        } else {
            $authPayload = [
                'user' => null,
                'can' => [
                    'manage_branches' => false,
                    'manage_staff' => false,
                    'access_pos' => false,
                    'access_orders' => false,
                    'access_reports' => false,
                    'access_expenses' => false,
                ],
            ];
        }

        return [
            ...parent::share($request),
            'auth' => $authPayload,
            'tenant' => $tenantData,
            'configs' => $tenantConfigs,
            'features' => $tenantData !== null ? TenantFeature::all() : [],
            'plan' => $tenantData !== null ? PlanRegistry::forCurrentTenant() : null,
            'subscription' => $tenantData !== null ? PlanRegistry::subscriptionStatus() : null,
            'active_branch' => $activeBranch,
            'available_branches' => $availableBranches,
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
                'warning' => fn () => $request->session()->get('warning'),
                'info' => fn () => $request->session()->get('info'),
                'provisioned_credentials' => fn () => $request->session()->get('provisioned_credentials'),
            ],
        ];
    }
}