<?php

declare(strict_types=1);

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Services\ReportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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
        $branchId = (int) (session('active_branch_id') ?: $request->user()?->branch_id ?: DB::table('branches')->first()?->id);
        $startDate = $request->query('start_date', date('Y-m-01'));
        $endDate = $request->query('end_date', date('Y-m-d'));

        $reportData = $reportService->getFinancialReport($branchId, $startDate, $endDate);

        return Inertia::render('Reports/Index', [
            'metrics' => $reportData['metrics'],
            'service_breakdown' => $reportData['service_breakdown'],
            'filters' => ['start_date' => $startDate, 'end_date' => $endDate],
        ]);
    }
}