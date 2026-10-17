<?php

declare(strict_types=1);

use App\Http\Controllers\Tenant\AuthController;
use App\Http\Controllers\Tenant\BranchController;
use App\Http\Controllers\Tenant\CashShiftController;
use App\Http\Controllers\Tenant\ExpenseController;
use App\Http\Controllers\Tenant\OrderController;
use App\Http\Controllers\Tenant\POSController;
use App\Http\Controllers\Tenant\ReportController;
use App\Http\Controllers\Tenant\StaffController;
use Illuminate\Support\Facades\Route;
use Stancl\Tenancy\Middleware\InitializeTenancyByDomain;
use Stancl\Tenancy\Middleware\PreventAccessFromCentralDomains;

Route::middleware([
    'web',
    InitializeTenancyByDomain::class,
    PreventAccessFromCentralDomains::class,
    \App\Http\Middleware\EnsureTenantIsActive::class,
])->group(function () {
    // Auth Routes
    Route::get('/login', [AuthController::class, 'loginPage'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])
        ->name('login.post')
        ->middleware('throttle:auth-throttle');
    Route::post('/login/pin', [AuthController::class, 'loginPin'])
        ->name('login.pin')
        ->middleware('throttle:pin-throttle');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/', function () {
        return redirect()->route('pos.index');
    });

    // POS Routes (Owner, Admin Cabang, Kasir)
    Route::middleware(['role:owner,admin_cabang,kasir'])->group(function () {
        Route::get('/pos', [POSController::class, 'index'])->name('pos.index');
        Route::post('/pos/calculate', [POSController::class, 'calculate'])
            ->name('pos.calculate')
            ->middleware('throttle:pos-calculate');
        Route::post('/pos/transactions', [POSController::class, 'store'])
            ->name('pos.store')
            ->middleware('throttle:pos-checkout');
        Route::get('/pos/transactions/{id}/receipt', [POSController::class, 'printReceipt'])->name('pos.receipt');
        Route::post('/pos/transactions/{id}/pay', [POSController::class, 'pay'])->name('pos.pay');
        Route::post('/pos/transactions/{id}/cancel', [POSController::class, 'cancel'])->name('pos.cancel');
    });

    // Order Tracking & Workflow Routes (Owner, Admin Cabang, Kasir, Produksi)
    Route::middleware(['role:owner,admin_cabang,kasir,produksi'])->group(function () {
        Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
        Route::get('/orders/{id}', [OrderController::class, 'show'])->name('orders.show');
        Route::post('/orders/{id}/status', [OrderController::class, 'updateStatus'])->name('orders.status');
    });

    // Operational Expenses & Cash Shifts (Owner, Admin Cabang, Kasir)
    Route::middleware(['role:owner,admin_cabang,kasir'])->group(function () {
        Route::get('/expenses', [ExpenseController::class, 'index'])->name('expenses.index');
        Route::post('/expenses', [ExpenseController::class, 'store'])->name('expenses.store');
        Route::delete('/expenses/{id}', [ExpenseController::class, 'destroy'])->name('expenses.destroy');

        Route::get('/shifts', [CashShiftController::class, 'index'])->name('shifts.index');
        Route::post('/shifts/open', [CashShiftController::class, 'open'])->name('shifts.open');
        Route::post('/shifts/{id}/close', [CashShiftController::class, 'close'])->name('shifts.close');
    });

    // Multi-Branch Management (Owner Only)
    Route::middleware(['role:owner'])->group(function () {
        Route::get('/branches', [BranchController::class, 'index'])->name('branches.index');
        Route::post('/branches', [BranchController::class, 'store'])->name('branches.store');
        Route::put('/branches/{id}', [BranchController::class, 'update'])->name('branches.update');
        Route::post('/branches/switch', [BranchController::class, 'switch'])->name('branches.switch');
    });

    // Staff & User Management (Owner, Admin Cabang)
    Route::middleware(['role:owner,admin_cabang'])->group(function () {
        Route::get('/staff', [StaffController::class, 'index'])->name('staff.index');
        Route::post('/staff', [StaffController::class, 'store'])->name('staff.store');
        Route::put('/staff/{id}', [StaffController::class, 'update'])->name('staff.update');
        Route::post('/staff/{id}/toggle-active', [StaffController::class, 'toggleActive'])->name('staff.toggle');
    });

    // Financial Reports (Owner, Admin Cabang)
    Route::middleware(['role:owner,admin_cabang'])->group(function () {
        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    });
});