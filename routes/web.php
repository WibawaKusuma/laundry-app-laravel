<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\LaundryPackageController;
use App\Http\Controllers\PromotionRuleController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\TransactionPaymentController;
use App\Http\Controllers\TransactionReceiptController;
use App\Http\Controllers\TransactionStatusController;
use App\Http\Controllers\TransactionWhatsappController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
});

Route::middleware('guest')->group(function (): void {
    Route::get('login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('login', [AuthenticatedSessionController::class, 'store'])->name('login.store');
});

Route::middleware('auth')->group(function (): void {
    Route::get('dashboard', DashboardController::class)->name('dashboard');
    Route::resource('customers', CustomerController::class)->except(['show']);
    Route::resource('expenses', ExpenseController::class)->except(['show']);
    Route::resource('packages', LaundryPackageController::class)->except(['show']);
    Route::resource('promotions', PromotionRuleController::class)->only(['index', 'edit', 'update'])->middleware('admin');
    Route::get('reports', [ReportController::class, 'index'])->name('reports.index');
    Route::resource('transactions', TransactionController::class)->only(['index', 'create', 'store', 'show']);
    Route::get('transactions/{transaction}/receipt', TransactionReceiptController::class)->name('transactions.receipt');
    Route::get('transactions/{transaction}/whatsapp', TransactionWhatsappController::class)->name('transactions.whatsapp');
    Route::post('transactions/{transaction}/payment', [TransactionPaymentController::class, 'store'])->name('transactions.payment.store');
    Route::delete('transactions/{transaction}/payment', [TransactionPaymentController::class, 'destroy'])->name('transactions.payment.destroy');
    Route::patch('transactions/{transaction}/status', [TransactionStatusController::class, 'update'])->name('transactions.status.update');
    Route::delete('transactions/{transaction}/status', [TransactionStatusController::class, 'destroy'])->name('transactions.status.destroy');
    Route::resource('users', UserController::class)->except(['show'])->middleware('admin');
    Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
});
