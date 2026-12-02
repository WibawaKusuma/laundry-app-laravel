<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class BranchContextService
{
    /**
     * Menentukan ID cabang aktif yang sah secara keamanan (OWASP BOLA Guard).
     * Kasir/Admin Cabang/Produksi dikunci mutlak pada branch_id miliknya.
     * Owner mengikuti parameter/session cabang aktif atau cabang utama di DB.
     */
    public static function resolveBranchId(?User $user = null, ?int $requestedBranchId = null): int
    {
        $user = $user ?? (Auth::user() instanceof User ? Auth::user() : null);

        if ($user && !$user->isOwner() && !empty($user->branch_id)) {
            return (int) $user->branch_id;
        }

        if ($requestedBranchId && DB::table('branches')->where('id', $requestedBranchId)->exists()) {
            return $requestedBranchId;
        }

        if (function_exists('session') && session()->isStarted()) {
            $sessionBranchId = session('active_branch_id');
            if ($sessionBranchId && DB::table('branches')->where('id', (int) $sessionBranchId)->exists()) {
                return (int) $sessionBranchId;
            }
        }

        if ($user && !empty($user->branch_id)) {
            return (int) $user->branch_id;
        }

        $fallbackId = DB::table('branches')->where('is_active', true)->orderBy('id')->value('id')
            ?? DB::table('branches')->orderBy('id')->value('id');

        if (!$fallbackId) {
            throw new DomainException('Tidak ada data cabang yang tersedia di database tenant.');
        }

        return (int) $fallbackId;
    }
}
