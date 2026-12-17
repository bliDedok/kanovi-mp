<?php

use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:barista'])->group(function () {
    Route::get('/barista', function () {
        return response('Modul Antrean Barista (LOC-PUSAT) terproteksi peran barista.', 200);
    })->name('barista.index');
});
