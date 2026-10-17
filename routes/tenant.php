<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Stancl\Tenancy\Middleware\InitializeTenancyByDomain;
use Stancl\Tenancy\Middleware\PreventAccessFromCentralDomains;
use Inertia\Inertia;
use Illuminate\Support\Facades\DB;

/*
|--------------------------------------------------------------------------
| Tenant Routes
|--------------------------------------------------------------------------
|
| Here you can register the tenant routes for your application.
| These routes are loaded by the TenantRouteServiceProvider.
|
*/

Route::middleware([
    'web',
    InitializeTenancyByDomain::class,
    PreventAccessFromCentralDomains::class,
])->group(function () {
    Route::get('/', function () {
        return redirect()->route('pos.index');
    });

    Route::get('/pos', function () {
        $categories = DB::table('categories')->get();
        $packages = DB::table('packages')
            ->leftJoin('categories', 'packages.category_id', '=', 'categories.id')
            ->leftJoin('units', 'packages.unit_id', '=', 'units.id')
            ->where('packages.is_active', true)
            ->select(
                'packages.*',
                'categories.name as category_name',
                'units.name as unit_name'
            )
            ->orderBy('packages.id')
            ->get();
        $customers = DB::table('customers')->limit(20)->get();

        return Inertia::render('POS/Index', [
            'categories' => $categories,
            'packages' => $packages,
            'customers' => $customers,
        ]);
    })->name('pos.index');
});