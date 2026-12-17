<?php

use App\Http\Controllers\Reports\ReportsController;
use App\Http\Controllers\Reports\StockAlertsController;
use App\Models\AuditLog;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:pemilik'])->group(function () {
    Route::get('/api/v1/owner/inventory/alerts', StockAlertsController::class)->name('owner.alerts');
    Route::patch('/api/v1/owner/inventory/{code}/threshold', [StockAlertsController::class, 'threshold'])->name('owner.threshold');
    Route::get('/owner', [ReportsController::class, 'index'])->name('owner.index');
    Route::get('/api/v1/owner/reports/summary', [ReportsController::class, 'summary'])
        ->name('owner.reports.summary');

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
