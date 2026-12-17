<?php

use App\Http\Controllers\Payments\PaymentsController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:kasir'])->group(function () {
    Route::get('/cashier/history', [PaymentsController::class, 'history'])->name('cashier.history');
    Route::post('/api/v1/payments/{code}/confirm', [PaymentsController::class, 'confirm'])->name('payments.confirm');
    Route::post('/api/v1/payments/{code}/cancel', [PaymentsController::class, 'cancel'])->name('payments.cancel');
});
