<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function (): void {
            // Kunci domain dicek paling awal, sebelum session dan auth.
            Route::middleware([\App\Http\Middleware\EnsureCentralDomain::class, 'web'])
                ->group(__DIR__.'/../routes/central.php');
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [
            \App\Http\Middleware\SecurityHeadersMiddleware::class,
            \App\Http\Middleware\HandleInertiaRequests::class,
        ]);
        $middleware->alias([
            'role' => \App\Http\Middleware\CheckTenantRole::class,
            'module' => \App\Http\Middleware\CheckModuleAccess::class,
            'feature' => \App\Http\Middleware\CheckFeatureToggle::class,
            'subscription.active' => \App\Http\Middleware\CheckSubscriptionActive::class,
        ]);
        $middleware->redirectGuestsTo(function (Request $request) {
            if ($request->is('superadmin*')) {
                return route('superadmin.login');
            }
            return route('login');
        });
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();