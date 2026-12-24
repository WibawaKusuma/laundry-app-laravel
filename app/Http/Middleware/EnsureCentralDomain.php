<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureCentralDomain
{
    /**
     * Rute superadmin hanya boleh dibuka dari central domain (CENTRAL_DOMAINS).
     * Domain POS tenant mendapat 404, seolah-olah halamannya tidak ada.
     */
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless(in_array($request->getHost(), config('tenancy.central_domains', []), true), 404);

        return $next($request);
    }
}
