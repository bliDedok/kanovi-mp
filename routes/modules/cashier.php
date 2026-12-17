<?php

use App\Http\Controllers\Catalog\MenuCatalogController;
use App\Http\Controllers\Orders\OrdersController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:kasir'])->group(function () {
    Route::get('/cashier', [MenuCatalogController::class, 'index'])->name('cashier.index');
    Route::get('/api/v1/catalog/menus', [MenuCatalogController::class, 'apiIndex'])->name('cashier.catalog.api');

    Route::post('/api/v1/orders', [OrdersController::class, 'store'])->name('cashier.orders.store');
    Route::get('/api/v1/orders/{orderCode}', [OrdersController::class, 'show'])->name('cashier.orders.show');
    Route::put('/api/v1/orders/{orderCode}/items', [OrdersController::class, 'updateItems'])->name('cashier.orders.update-items');
});
