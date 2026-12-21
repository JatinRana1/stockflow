<?php

use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PasswordController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\PurchaseController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SaleController;
use App\Http\Controllers\SessionController;
use App\Http\Controllers\StockMovementController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\TokenController;
use App\Http\Controllers\UserController;
use App\Http\Middleware\EnsureActive;
use App\Models\User;
use App\Services\ReportService;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function (): void {
    Route::view('/', 'login')->name('home');
    Route::view('/login', 'login')->name('login');
    Route::post('/login', [SessionController::class, 'store'])->middleware('throttle:30,1,login')->name('login.store');
    Route::view('/forgot-password', 'forgot-password')->name('password.request');
    Route::post('/forgot-password', [PasswordController::class, 'email'])->middleware('throttle:5,1,forgot')->name('password.email');
    Route::view('/reset-password/{token}', 'reset-password')->name('password.reset');
    Route::post('/reset-password', [PasswordController::class, 'update'])->middleware('throttle:10,1,reset')->name('password.update');
});

Route::middleware(['auth', EnsureActive::class, 'auth.session'])->group(function (): void {
    Route::get('/tokens', [TokenController::class, 'index'])->name('tokens.index');
    Route::post('/tokens', [TokenController::class, 'store'])->middleware('throttle:5,1,tokens')->name('tokens.store');
    Route::delete('/tokens/{token}', [TokenController::class, 'destroy'])->whereNumber('token')->name('tokens.destroy');
    Route::get('/reports/{report}/csv', [ReportController::class, 'export'])->whereIn('report', array_keys(ReportService::REPORTS))->middleware('throttle:10,1,csv')->name('reports.export');
    Route::get('/reports/{report?}', [ReportController::class, 'index'])->whereIn('report', array_keys(ReportService::REPORTS))->name('reports.index');
    Route::get('/stock-movements', StockMovementController::class)->name('stock-movements.index');
    Route::resource('sales', SaleController::class)->only(['index', 'create', 'store', 'show']);
    Route::resource('purchases', PurchaseController::class)->only(['index', 'create', 'store', 'show']);
    Route::resource('categories', CategoryController::class)->withTrashed(['show']);
    Route::resource('products', ProductController::class)->withTrashed(['show']);
    Route::resource('suppliers', SupplierController::class)->withTrashed(['show']);
    Route::resource('customers', CustomerController::class)->withTrashed(['show']);
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::post('/logout', [SessionController::class, 'destroy'])->name('logout');
    Route::middleware('can:create,'.User::class)->group(function (): void {
        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::patch('/users/{user}/status', [UserController::class, 'changeStatus'])->can('changeStatus', 'user')->name('users.status');
    });
});
