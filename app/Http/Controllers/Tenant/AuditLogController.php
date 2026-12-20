<?php

declare(strict_types=1);

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class AuditLogController extends Controller
{
    public function index(Request $request): Response
    {
        $search = trim((string) $request->query('q', ''));
        $action = trim((string) $request->query('action', ''));

        $query = DB::table('activity_logs')
            ->leftJoin('branches', 'activity_logs.branch_id', '=', 'branches.id')
            ->select('activity_logs.*', 'branches.name as branch_name');

        if ($action !== '') {
            $query->where('activity_logs.action', $action);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('activity_logs.description', 'ILIKE', "%{$search}%")
                    ->orWhere('activity_logs.user_name', 'ILIKE', "%{$search}%");
            });
        }

        $logs = $query->orderByDesc('activity_logs.id')->paginate(25)->withQueryString();
        $actions = DB::table('activity_logs')->distinct()->orderBy('action')->pluck('action')->all();

        return Inertia::render('Settings/AuditLogs', [
            'logs' => $logs,
            'actions' => $actions,
            'filters' => ['q' => $search, 'action' => $action],
        ]);
    }
}
