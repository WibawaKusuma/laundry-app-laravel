<?php

declare(strict_types=1);

use App\Http\Controllers\Tenant\AuditLogController;
use App\Http\Controllers\Tenant\AuthController;
use App\Http\Controllers\Tenant\BranchController;
use App\Http\Controllers\Tenant\BrandSettingsController;
use App\Http\Controllers\Tenant\CashShiftController;
use App\Http\Controllers\Tenant\CustomerController;
use App\Http\Controllers\Tenant\ExpenseController;
use App\Http\Controllers\Tenant\OrderController;
use App\Http\Controllers\Tenant\PackageController;
use App\Http\Controllers\Tenant\POSController;
use App\Http\Controllers\Tenant\PromoController;
use App\Http\Controllers\Tenant\ReportController;
use App\Http\Controllers\Tenant\ServiceAttributeController;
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
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::put('/profile/password', [AuthController::class, 'updatePassword'])->name('profile.password');

    // POS Routes (Protected by module:pos & subscription.active)
    Route::middleware(['module:pos', 'subscription.active'])->group(function () {
        Route::get('/pos', [POSController::class, 'index'])->name('pos.index');
        Route::get('/pos/customers/search', [POSController::class, 'searchCustomers'])->name('pos.customers.search');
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

    // Master Pelanggan (Protected by module:customers)
    Route::middleware(['module:customers'])->group(function () {
        Route::get('/customers', [CustomerController::class, 'index'])->name('customers.index');
        Route::post('/customers', [CustomerController::class, 'store'])->name('customers.store');
        Route::get('/customers/{id}', [CustomerController::class, 'show'])->name('customers.show');
        Route::put('/customers/{id}', [CustomerController::class, 'update'])->name('customers.update');
        Route::post('/customers/{id}/toggle-active', [CustomerController::class, 'toggleActive'])->name('customers.toggle');
    });

    // Master Paket Layanan (Protected by module:packages)
    Route::middleware(['module:packages'])->group(function () {
        Route::get('/packages', [PackageController::class, 'index'])->name('packages.index');
        Route::post('/packages', [PackageController::class, 'store'])->name('packages.store');
        Route::put('/packages/{id}', [PackageController::class, 'update'])->name('packages.update');
        Route::post('/packages/{id}/toggle-active', [PackageController::class, 'toggleActive'])->name('packages.toggle');
    });

    // Order Tracking & Workflow Routes (Protected by module:orders)
    Route::middleware(['module:orders'])->group(function () {
        Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
        Route::get('/orders/{id}', [OrderController::class, 'show'])->name('orders.show');
        Route::post('/orders/{id}/status', [OrderController::class, 'updateStatus'])
            ->name('orders.status')
            ->middleware('subscription.active');
    });

    // Operational Expenses (Protected by module:expenses & feature:expenses)
    Route::middleware(['module:expenses', 'feature:expenses'])->group(function () {
        Route::get('/expenses', [ExpenseController::class, 'index'])->name('expenses.index');
        Route::post('/expenses', [ExpenseController::class, 'store'])
            ->name('expenses.store')
            ->middleware('subscription.active');
        Route::delete('/expenses/{id}', [ExpenseController::class, 'destroy'])->name('expenses.destroy');
    });

    // Cash Shifts (Protected by module:shifts)
    Route::middleware(['module:shifts'])->group(function () {
        Route::get('/shifts', [CashShiftController::class, 'index'])->name('shifts.index');
        Route::post('/shifts/open', [CashShiftController::class, 'open'])
            ->name('shifts.open')
            ->middleware('subscription.active');
        Route::post('/shifts/{id}/close', [CashShiftController::class, 'close'])->name('shifts.close');
        Route::post('/shifts/toggle-require', [CashShiftController::class, 'toggleRequireOpen'])
            ->name('shifts.toggle-require')
            ->middleware('role:owner');
    });

    // Multi-Branch Management (Protected by module:branches)
    Route::middleware(['module:branches'])->group(function () {
        Route::get('/branches', [BranchController::class, 'index'])->name('branches.index');
        Route::post('/branches', [BranchController::class, 'store'])->name('branches.store');
        Route::put('/branches/{id}', [BranchController::class, 'update'])->name('branches.update');
        Route::post('/branches/switch', [BranchController::class, 'switch'])->name('branches.switch');
    });

    // Master Atribut Layanan (Protected by module:settings)
    Route::middleware(['module:settings'])->group(function () {
        Route::get('/settings/brand', [BrandSettingsController::class, 'index'])
            ->name('settings.brand')
            ->middleware('role:owner');
        Route::post('/settings/brand', [BrandSettingsController::class, 'update'])
            ->name('settings.brand.update')
            ->middleware('role:owner');
        Route::get('/settings/audit-logs', [AuditLogController::class, 'index'])
            ->name('settings.audit-logs')
            ->middleware('role:owner');

        Route::middleware(['role:owner'])->prefix('promos')->name('promos.')->group(function () {
            Route::get('/', [PromoController::class, 'index'])->name('index');
            Route::post('/', [PromoController::class, 'store'])->name('store');
            Route::put('/{id}', [PromoController::class, 'update'])->name('update');
            Route::post('/{id}/toggle-active', [PromoController::class, 'toggleActive'])->name('toggle');
            Route::delete('/{id}', [PromoController::class, 'destroy'])->name('destroy');
        });
        Route::get('/settings/services', [ServiceAttributeController::class, 'index'])->name('settings.services');
        Route::post('/settings/categories', [ServiceAttributeController::class, 'storeCategory'])->name('settings.categories.store');
        Route::put('/settings/categories/{id}', [ServiceAttributeController::class, 'updateCategory'])->name('settings.categories.update');
        Route::delete('/settings/categories/{id}', [ServiceAttributeController::class, 'destroyCategory'])->name('settings.categories.destroy');
        Route::post('/settings/service-types', [ServiceAttributeController::class, 'storeServiceType'])->name('settings.service-types.store');
        Route::put('/settings/service-types/{id}', [ServiceAttributeController::class, 'updateServiceType'])->name('settings.service-types.update');
        Route::delete('/settings/service-types/{id}', [ServiceAttributeController::class, 'destroyServiceType'])->name('settings.service-types.destroy');
        Route::post('/settings/units', [ServiceAttributeController::class, 'storeUnit'])->name('settings.units.store');
        Route::put('/settings/units/{id}', [ServiceAttributeController::class, 'updateUnit'])->name('settings.units.update');
        Route::delete('/settings/units/{id}', [ServiceAttributeController::class, 'destroyUnit'])->name('settings.units.destroy');
        Route::post('/settings/expense-categories', [ServiceAttributeController::class, 'storeExpenseCategory'])->name('settings.expense-categories.store');
        Route::put('/settings/expense-categories/{id}', [ServiceAttributeController::class, 'updateExpenseCategory'])->name('settings.expense-categories.update');
        Route::delete('/settings/expense-categories/{id}', [ServiceAttributeController::class, 'destroyExpenseCategory'])->name('settings.expense-categories.destroy');
    });

    // Staff & User Management (Protected by module:staff)
    Route::middleware(['module:staff'])->group(function () {
        Route::get('/staff', [StaffController::class, 'index'])->name('staff.index');
        Route::post('/staff', [StaffController::class, 'store'])->name('staff.store');
        Route::put('/staff/{id}', [StaffController::class, 'update'])->name('staff.update');
        Route::post('/staff/{id}/toggle-active', [StaffController::class, 'toggleActive'])->name('staff.toggle');
    });

    // Financial Reports (Protected by module:reports)
    Route::middleware(['module:reports'])->group(function () {
        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    });
});