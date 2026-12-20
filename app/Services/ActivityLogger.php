<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ActivityLogger
{
    public static function log(
        string $action,
        string $description,
        ?string $subjectType = null,
        ?int $subjectId = null,
        ?int $branchId = null,
        ?int $userId = null
    ): void {
        try {
            $user = Auth::user();
            DB::table('activity_logs')->insert([
                'branch_id' => $branchId ?? ($user?->branch_id ?? session('active_branch_id')),
                'user_id' => $userId ?? $user?->id,
                'user_name' => $user?->name ?? 'System',
                'action' => $action,
                'subject_type' => $subjectType,
                'subject_id' => $subjectId,
                'description' => $description,
                'ip_address' => request()?->ip(),
                'created_at' => now(),
            ]);
        } catch (\Throwable) {
            // Never interrupt core business flow due to audit logging
        }
    }
}
