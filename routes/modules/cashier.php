<?php

use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:kasir'])->group(function () {
    Route::get('/cashier', function () {
        return response('Modul Kasir (LOC-RESTART) terproteksi peran kasir.', 200);
    })->name('cashier.index');
});
