<?php

declare(strict_types=1);

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Services\BranchContextService;
use App\Services\ReportService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ReportController extends Controller
{
    /**
     * Dashboard Laporan Keuangan, Omzet & Laba/Rugi Operasional.
     */
    public function index(Request $request, ?ReportService $reportService = null): Response
    {
        $reportService = $reportService ?? app(ReportService::class);
        $user = $request->user();
        $scope = $request->query('scope', 'branch');
        $branchId = ($user && $user->isOwner() && $scope === 'all')
            ? null
            : BranchContextService::resolveBranchId($user);

        $startDate = $request->query('start_date', date('Y-m-01'));
        $endDate = $request->query('end_date', date('Y-m-d'));

        $reportData = $reportService->getFinancialReport($branchId, $startDate, $endDate);

        return Inertia::render('Reports/Index', [
            'metrics' => $reportData['metrics'],
            'service_breakdown' => $reportData['service_breakdown'],
            'payment_method_breakdown' => $reportData['payment_method_breakdown'],
            'branch_breakdown' => $reportData['branch_breakdown'],
            'daily_trend' => $reportData['daily_trend'],
            'monthly_trend' => $reportData['monthly_trend'],
            'filters' => ['start_date' => $startDate, 'end_date' => $endDate, 'scope' => $scope],
        ]);
    }
}
