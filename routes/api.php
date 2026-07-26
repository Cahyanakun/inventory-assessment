<?php

use App\Http\Controllers\API\ProductController;
use App\Http\Controllers\API\StockMovementController;
use App\Http\Controllers\API\WarehouseController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')
    ->middleware(['auth:sanctum', 'throttle:api-v1'])
    ->group(function () {
        Route::get('products', [ProductController::class, 'index']);
        Route::get('products/{product}', [ProductController::class, 'show']);
        Route::post('stock-movements', [StockMovementController::class, 'store']);
        Route::get('warehouses/{warehouse}/stock', [WarehouseController::class, 'stock']);
        Route::get('stock-report', [WarehouseController::class, 'stockReport']);
    });
