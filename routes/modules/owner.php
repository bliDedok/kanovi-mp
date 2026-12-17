<?php

use App\Models\AuditLog;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:pemilik'])->group(function () {
    Route::get('/owner', function () {
        return response('Modul Dasbor Pemilik terproteksi peran pemilik.', 200);
    })->name('owner.index');

    Route::get('/owner/audit-logs', function () {
        $logs = AuditLog::with('actor:id,username,role')
            ->orderByDesc('id')
            ->limit(50)
            ->get();

        return response()->json([
            'success' => true,
            'message' => 'Riwayat audit tindakan penting berhasil dimuat.',
            'data' => $logs,
        ]);
    })->name('owner.audit-logs');
});
