<?php

use App\Http\Controllers\Catalog\MenuCatalogController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:kasir'])->group(function () {
    Route::get('/cashier', [MenuCatalogController::class, 'index'])->name('cashier.index');
    Route::get('/api/v1/catalog/menus', [MenuCatalogController::class, 'apiIndex'])->name('cashier.catalog.api');
});
