<?php

use App\Http\Controllers\Central\AuthController;
use App\Http\Controllers\Central\DashboardController;
use App\Http\Controllers\Central\PlanController;
use App\Http\Controllers\Central\TenantController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    $host = request()->getHost();
    $centralDomains = config('tenancy.central_domains', ['127.0.0.1', 'localhost']);
    if (!in_array($host, $centralDomains, true)) {
        return redirect()->route('pos.index');
    }
    return redirect()->route('superadmin.dashboard');
});

// Central Superadmin Guest Auth
Route::get('/superadmin/login', [AuthController::class, 'loginPage'])->name('superadmin.login');
Route::post('/superadmin/login', [AuthController::class, 'login'])
    ->name('superadmin.login.post')
    ->middleware('throttle:auth-throttle');
Route::post('/superadmin/logout', [AuthController::class, 'logout'])->name('superadmin.logout');

// Central Superadmin Authenticated Management
Route::middleware(['auth:superadmin'])->prefix('superadmin')->name('superadmin.')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/tenants', [TenantController::class, 'index'])->name('tenants.index');
    Route::post('/tenants', [TenantController::class, 'store'])->name('tenants.store');
    Route::post('/tenants/{id}/toggle-active', [TenantController::class, 'toggleActive'])->name('tenants.toggle');
    Route::post('/tenants/{id}/plan', [TenantController::class, 'updatePlan'])->name('tenants.plan');
    Route::post('/tenants/{id}/extend', [TenantController::class, 'extendSubscription'])->name('tenants.extend');

    Route::get('/plans', [PlanController::class, 'index'])->name('plans.index');
    Route::post('/plans', [PlanController::class, 'store'])->name('plans.store');
    Route::put('/plans/{id}', [PlanController::class, 'update'])->name('plans.update');
    Route::delete('/plans/{id}', [PlanController::class, 'destroy'])->name('plans.destroy');
});