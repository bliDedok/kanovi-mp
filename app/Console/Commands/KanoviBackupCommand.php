<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class KanoviBackupCommand extends Command
{
    protected $signature = 'kanovi:backup
        {--output= : Path berkas cadangan (default: storage/backups/kanovi_backup_YYYYMMDD_HHMMSS.json)}';

    protected $description = 'Buat cadangan data contoh KANOVI (JSON snapshot portabel) dan tampilkan ringkasan verifikasi M02.';

    /** @var array<int, string> */
    private array $tables = [
        'locations',
        'users',
        'menus',
        'ingredients',
        'menu_recipes',
        'orders',
        'order_items',
        'payments',
        'stock_mutations',
        'audit_logs',
    ];

    public function handle(): int
    {
        $timestamp = now()->format('Ymd_His');
        $defaultPath = storage_path("backups/kanovi_backup_{$timestamp}.json");
        $outputPath = $this->option('output') ?: $defaultPath;

        File::ensureDirectoryExists(dirname($outputPath));

        $latestMigration = DB::table('migrations')->orderByDesc('id')->value('migration');
        $payload = [
            'meta' => [
                'app' => config('app.name'),
                'data_mode' => env('KANOVI_DATA_MODE', 'testing'),
                'source_connection' => config('database.default'),
                'source_database' => config('database.connections.'.config('database.default').'.database'),
                'schema_version' => $latestMigration,
                'created_at' => now()->toIso8601String(),
            ],
            'tables' => [],
        ];

        $rowSummary = [];
        foreach ($this->tables as $table) {
            $rows = DB::table($table)->get()->map(fn ($r) => (array) $r)->all();
            $payload['tables'][$table] = $rows;
            $rowSummary[] = [$table, count($rows)];
        }

        File::put($outputPath, json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

        $this->info('Cadangan KANOVI berhasil dibuat (simpan di luar repositori publik).');
        $this->line('Berkas        : '.$outputPath);
        $this->line('Versi skema   : '.($latestMigration ?? '(belum ada migrasi)'));
        $this->line('Waktu         : '.$payload['meta']['created_at']);

        $this->table(['Tabel', 'Jumlah Baris'], $rowSummary);

        $stockRows = DB::table('ingredients')
            ->orderBy('code')
            ->get(['code', 'name', 'unit', 'current_stock', 'min_threshold'])
            ->map(fn ($i) => [$i->code, $i->name, $i->unit, $i->current_stock, $i->min_threshold])
            ->all();

        if (! empty($stockRows)) {
            $this->table(['Kode', 'Bahan', 'Satuan', 'Saldo Pembanding', 'Ambang'], $stockRows);
        }

        return self::SUCCESS;
    }
}
