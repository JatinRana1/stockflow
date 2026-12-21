<?php

use App\Http\Controllers\Api\V1\InventoryController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->middleware(['auth:sanctum', 'throttle:60,1,inventory-api'])->controller(InventoryController::class)->group(function (): void {
    Route::get('products', 'products');
    Route::get('products/{product}', 'product')->whereNumber('product');
    Route::get('categories', 'categories');
    Route::get('stock-movements', 'movements');
    Route::get('sales', 'sales');
    Route::get('purchases', 'purchases');
});
