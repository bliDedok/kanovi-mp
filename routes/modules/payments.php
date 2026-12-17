<?php

use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:kasir'])->prefix('api/v1/payments')->name('payments.')->group(function () {
    // Endpoint pembayaran tunai/QRIS manual & pembatalan (#13)
});
