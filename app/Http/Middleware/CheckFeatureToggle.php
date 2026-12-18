<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Support\TenantFeature;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckFeatureToggle
{
    public function handle(Request $request, Closure $next, string $feature): Response
    {
        if (!TenantFeature::isEnabled($feature)) {
            if ($request->expectsJson() && !$request->header('X-Inertia')) {
                return response()->json([
                    'message' => "Fitur '{$feature}' sedang dinonaktifkan oleh Owner.",
                ], 403);
            }

            abort(403, "Fitur '{$feature}' sedang dinonaktifkan oleh Owner.");
        }

        return $next($request);
    }
}
