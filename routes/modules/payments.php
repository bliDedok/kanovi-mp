<?php

use App\Http\Controllers\Payments\PaymentsController;
use App\Http\Controllers\Receipts\ReceiptsController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:kasir'])->group(function () {
    Route::post('/api/v1/receipts/{code}/reprint', [ReceiptsController::class, 'show'])->name('receipts.reprint');
    Route::get('/cashier/history', [PaymentsController::class, 'history'])->name('cashier.history');
    Route::post('/api/v1/payments/{code}/confirm', [PaymentsController::class, 'confirm'])->name('payments.confirm');
    Route::post('/api/v1/payments/{code}/cancel', [PaymentsController::class, 'cancel'])->name('payments.cancel');
});

Route::middleware(['auth', 'role:kasir,pemilik'])->group(function () {
    Route::get('/receipts/{code}', [ReceiptsController::class, 'show'])->name('receipts.show');
    Route::get('/api/v1/receipts/{code}', [ReceiptsController::class, 'show'])->name('receipts.data');
});
