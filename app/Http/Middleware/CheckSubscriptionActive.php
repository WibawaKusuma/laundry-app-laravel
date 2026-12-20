<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Support\PlanRegistry;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckSubscriptionActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $sub = PlanRegistry::subscriptionStatus();
        if (!$sub['is_expired']) {
            return $next($request);
        }

        $message = 'Masa langganan telah berakhir (' . ($sub['expires_at'] ?? '-') . '). Modul ini dikunci sampai langganan diperpanjang.';

        if ($request->expectsJson() || $request->is('pos/calculate', 'pos/transactions*')) {
            return response()->json(['message' => $message], 403);
        }

        $user = $request->user();
        $fallback = ($user && ($user->isOwner() || $user->hasModuleAccess('orders'))) ? '/orders' : '/login';

        return redirect($fallback)->with('error', $message);
    }
}
