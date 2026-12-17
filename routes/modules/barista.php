<?php

use Illuminate\Support\Facades\Route;

// Rute modul barista: antrean (#14) dan sinkronisasi (#16)
Route::get('/barista', function () {
    return response('Modul Antrean Barista (LOC-PUSAT) siap diimplementasikan pada Issue #14 dan #16.', 200);
})->name('barista.index');
