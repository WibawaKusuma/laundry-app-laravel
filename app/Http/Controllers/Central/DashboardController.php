<?php

namespace App\Http\Controllers\Central;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    /**
     * Dasbor ringkasan performa bisnis SaaS & metrik MRR.
     */
    public function index(Request $request): Response
    {
        $tenants = Tenant::with('domains')->orderBy('created_at', 'desc')->get();

        $totalTenants = $tenants->count();
        $activeTenants = $tenants->where('is_active', true)->count();
        $suspendedTenants = $tenants->where('is_active', false)->count();

        $starterCount = $tenants->where('plan', 'starter')->count();
        $bisnisCount = $tenants->where('plan', 'bisnis')->count();
        $enterpriseCount = $tenants->where('plan', 'enterprise')->count();

        $mrr = ($starterCount * 50000) + ($bisnisCount * 100000) + ($enterpriseCount * 250000);

        return Inertia::render('Central/Dashboard', [
            'metrics' => [
                'total_tenants' => $totalTenants,
                'active_tenants' => $activeTenants,
                'suspended_tenants' => $suspendedTenants,
                'starter_count' => $starterCount,
                'bisnis_count' => $bisnisCount,
                'enterprise_count' => $enterpriseCount,
                'mrr' => $mrr,
            ],
            'recent_tenants' => $tenants->take(5)->values(),
        ]);
    }
}