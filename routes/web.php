<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

/*
 * Section C — Stock Adjustment (Livewire + Alpine.js)
 *
 * Auth: This app is Filament-only, so there is no standalone web auth setup.
 * We reuse Filament's web session guard ('web') which is active after a user
 * logs in through /admin. The `auth` middleware checks the default 'web' guard,
 * which is the same guard Filament uses — so any logged-in Filament user can
 * access this page without a separate login flow.
 */
Route::get('/stock-adjustment', App\Livewire\StockAdjustmentManager::class)
    ->middleware(['auth'])
    ->name('stock-adjustment');
