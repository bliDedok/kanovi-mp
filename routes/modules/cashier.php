<?php

use Illuminate\Support\Facades\Route;

// Rute modul kasir: katalog (#11), pesanan (#12), struk (#18)
Route::get('/cashier', function () {
    return response('Modul Kasir (LOC-RESTART) siap diimplementasikan pada Issue #11, #12, dan #18.', 200);
})->name('cashier.index');
