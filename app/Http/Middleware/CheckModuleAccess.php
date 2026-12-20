<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Support\PlanRegistry;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckModuleAccess
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next, string $module): Response
    {
        $user = $request->user();

        if (!$user) {
            return $request->expectsJson() 
                ? response()->json(['message' => 'Unauthenticated.'], 401)
                : redirect()->guest('/login');
        }

        if (function_exists('tenant') && tenant() && !PlanRegistry::allowsModule($module)) {
            $planName = PlanRegistry::forCurrentTenant()['name'] ?? 'Saat Ini';
            $msg = "Modul '{$module}' tidak termasuk dalam paket {$planName}. Silakan hubungi admin untuk upgrade paket.";

            if ($request->expectsJson()) {
                return response()->json(['message' => $msg], 403);
            }

            $fallback = $module !== 'orders' ? '/orders' : '/login';
            return redirect($fallback)->with('error', $msg);
        }

        // Owner always has full access within plan modules
        if ($user->isOwner()) {
            return $next($request);
        }

        if (!$user->hasModuleAccess($module)) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => "Akses ditolak: Anda tidak memiliki izin untuk membuka modul '{$module}'."
                ], 403);
            }

            $permissions = $user->getPermissionCodes();
            $fallback = in_array('pos', $permissions, true) ? '/pos' : (in_array('orders', $permissions, true) ? '/orders' : '/login');

            return redirect($fallback)->with('error', "Akses ditolak: Anda tidak memiliki hak akses ke modul tersebut.");
        }

        return $next($request);
    }
}
