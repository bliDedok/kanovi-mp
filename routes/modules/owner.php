<?php

use Illuminate\Support\Facades\Route;

// Rute modul pemilik: laporan, rekonsiliasi, & peringatan stok (#17, #19)
Route::get('/owner', function () {
    return response('Modul Dasbor Pemilik siap diimplementasikan pada Issue #17 dan #19.', 200);
})->name('owner.index');
