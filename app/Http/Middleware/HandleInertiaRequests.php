<?php

namespace App\Http\Middleware;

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

        if (function_exists('tenant') && tenant()) {
            $tenantData = [
                'id' => tenant('id'),
                'brand_name' => tenant('name') ?: tenant('id'),
                'package_plan' => tenant('plan') ?: 'starter',
                'max_branches' => (int) (tenant('max_branches') ?: 1),
            ];

            try {
                $tenantConfigs = DB::table('configs')->pluck('value', 'key')->toArray();
            } catch (\Throwable $e) {
                $tenantConfigs = [];
            }

            try {
                $branchesQuery = DB::table('branches')->where('is_active', true);
                
                if ($user && !$user->isOwner() && $user->branch_id) {
                    $branchesQuery->where('id', $user->branch_id);
                }
                
                $availableBranches = $branchesQuery->orderBy('name')->get();

                // Determine active branch
                if ($user && !$user->isOwner() && $user->branch_id) {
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

        return [
            ...parent::share($request),
            'auth' => [
                'user' => $user ? [
                    'id' => $user->id,
                    'name' => $user->name,
                    'username' => $user->username,
                    'role' => $user->role,
                    'branch_id' => $user->branch_id,
                    'branch_name' => $activeBranch?->name,
                ] : null,
                'can' => [
                    'manage_branches' => $user ? $user->isOwner() : true,
                    'manage_staff' => $user ? ($user->isOwner() || $user->isAdminCabang()) : true,
                    'access_pos' => $user ? !$user->isProduksi() : true,
                    'access_orders' => true,
                    'access_reports' => $user ? ($user->isOwner() || $user->isAdminCabang()) : true,
                    'access_expenses' => $user ? ($user->isOwner() || $user->isAdminCabang()) : true,
                ],
            ],
            'tenant' => $tenantData,
            'configs' => $tenantConfigs,
            'active_branch' => $activeBranch,
            'available_branches' => $availableBranches,
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
                'warning' => fn () => $request->session()->get('warning'),
                'info' => fn () => $request->session()->get('info'),
            ],
        ];
    }
}