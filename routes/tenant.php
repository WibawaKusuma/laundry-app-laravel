<?php

declare(strict_types=1);

use App\Http\Controllers\Tenant\OrderController;
use App\Http\Controllers\Tenant\POSController;
use Illuminate\Support\Facades\Route;
use Stancl\Tenancy\Middleware\InitializeTenancyByDomain;
use Stancl\Tenancy\Middleware\PreventAccessFromCentralDomains;

Route::middleware([
    'web',
    InitializeTenancyByDomain::class,
    PreventAccessFromCentralDomains::class,
])->group(function () {
    Route::get('/', function () {
        return redirect()->route('pos.index');
    });

    // POS Routes
    Route::get('/pos', [POSController::class, 'index'])->name('pos.index');
    Route::post('/pos/calculate', [POSController::class, 'calculate'])->name('pos.calculate');
    Route::post('/pos/transactions', [POSController::class, 'store'])->name('pos.store');
    Route::get('/pos/transactions/{id}/receipt', [POSController::class, 'printReceipt'])->name('pos.receipt');
    Route::post('/pos/transactions/{id}/pay', [POSController::class, 'pay'])->name('pos.pay');
    Route::post('/pos/transactions/{id}/cancel', [POSController::class, 'cancel'])->name('pos.cancel');

    // Laundry Status & Order Workflow Routes
    Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
    Route::get('/orders/{id}', [OrderController::class, 'show'])->name('orders.show');
    Route::post('/orders/{id}/status', [OrderController::class, 'updateStatus'])->name('orders.status');
});