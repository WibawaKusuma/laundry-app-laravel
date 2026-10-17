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

            $branchId = session('active_branch_id');
            try {
                if ($branchId) {
                    $activeBranch = DB::table('branches')->where('id', $branchId)->first();
                }
                if (!$activeBranch) {
                    $activeBranch = DB::table('branches')->where('is_active', true)->first();
                }
            } catch (\Throwable $e) {
                $activeBranch = null;
            }
        }

        return [
            ...parent::share($request),
            'auth' => [
                'user' => $request->user() ? [
                    'id' => $request->user()->id,
                    'name' => $request->user()->name,
                    'username' => $request->user()->username,
                    'role' => $request->user()->role,
                    'branch_id' => $request->user()->branch_id,
                ] : null,
            ],
            'tenant' => $tenantData,
            'configs' => $tenantConfigs,
            'active_branch' => $activeBranch,
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
                'warning' => fn () => $request->session()->get('warning'),
                'info' => fn () => $request->session()->get('info'),
            ],
        ];
    }
}