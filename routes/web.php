<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    $dbConnected = false;
    $dbName = config('database.connections.'.config('database.default').'.database');

    try {
        DB::connection()->getPdo();
        $dbConnected = true;
    } catch (\Throwable $e) {
        $dbConnected = false;
    }

    return view('home', [
        'dbConnected' => $dbConnected,
        'dbName' => $dbName,
        'dataMode' => env('KANOVI_DATA_MODE', 'testing'),
    ]);
})->name('home');

Route::get('/health', function () {
    $dbConnected = false;

    try {
        DB::connection()->getPdo();
        $dbConnected = true;
    } catch (\Throwable $e) {
        $dbConnected = false;
    }

    return response()->json([
        'status' => 'ok',
        'app' => config('app.name'),
        'data_mode' => env('KANOVI_DATA_MODE', 'testing'),
        'db_connection' => config('database.default'),
        'db_connected' => $dbConnected,
        'timezone' => config('app.timezone'),
        'server_time' => now()->toIso8601String(),
    ]);
})->name('health');

// Registrasi rute modular sesuai docs/struktur-folder-tim.md
foreach (['auth', 'cashier', 'barista', 'payments', 'owner'] as $module) {
    $moduleFile = base_path("routes/modules/{$module}.php");
    if (file_exists($moduleFile)) {
        require $moduleFile;
    }
}
