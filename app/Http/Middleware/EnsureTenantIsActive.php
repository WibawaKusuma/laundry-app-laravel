<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureTenantIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        if (function_exists('tenant') && tenant() && !tenant('is_active')) {
            return response()->view('errors.tenant_suspended', [
                'tenant' => tenant(),
            ], 403);
        }

        return $next($request);
    }
}