<?php

use App\Http\Controllers\Queue\QueueController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:barista'])->group(function () {
    Route::get('/barista', [QueueController::class, 'index'])->name('barista.index');
    Route::patch('/api/v1/queue/{orderCode}/status', [QueueController::class, 'update'])->name('queue.update');
});

Route::get('/api/v1/queue', [QueueController::class, 'index'])->middleware(['auth', 'role:kasir,barista,pemilik'])->name('queue.index');
