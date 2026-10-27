<?php

declare(strict_types=1);

namespace App\Http\Middleware;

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

        // Owner always has full access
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
