<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;

class KanoviRestoreCommand extends Command
{
    protected $signature = 'kanovi:restore
        {file : Path berkas cadangan JSON dari kanovi:backup}
        {--target-db= : Nama basis data tujuan (wajib berbeda dari sumber untuk mencegah timpa data)}';

    protected $description = 'Pulihkan cadangan KANOVI ke basis data uji terpisah tanpa menimpa sumber.';

    /** @var array<int, string> */
    private array $insertOrder = [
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
        $filePath = $this->argument('file');
        if (! File::exists($filePath)) {
            $this->error("Berkas cadangan tidak ditemukan: {$filePath}");
            return self::FAILURE;
        }

        $decoded = json_decode(File::get($filePath), true);
        if (! is_array($decoded) || ! isset($decoded['meta'], $decoded['tables'])) {
            $this->error('Format berkas cadangan tidak valid.');
            return self::FAILURE;
        }

        $sourceDb = (string) ($decoded['meta']['source_database'] ?? '');
        $targetDb = (string) ($this->option('target-db') ?: config('database.connections.'.config('database.default').'.database'));

        if ($sourceDb !== '' && $targetDb === $sourceDb) {
            $this->error("Pemulihan ditolak: basis data tujuan ({$targetDb}) sama dengan sumber ({$sourceDb}). Gunakan basis data uji terpisah (mis. kanovi_pos_restore_test).");
            return self::FAILURE;
        }

        Schema::disableForeignKeyConstraints();
        try {
            DB::transaction(function () use ($decoded) {
                foreach (array_reverse($this->insertOrder) as $table) {
                    DB::table($table)->delete();
                }

                foreach ($this->insertOrder as $table) {
                    $rows = $decoded['tables'][$table] ?? [];
                    if (! empty($rows)) {
                        DB::table($table)->insert($rows);
                    }
                }
            });
        } finally {
            Schema::enableForeignKeyConstraints();
        }

        $this->info("Pemulihan selesai ke tujuan terpisah ({$targetDb}).");
        $summary = [];
        foreach ($this->insertOrder as $table) {
            $summary[] = [$table, DB::table($table)->count()];
        }
        $this->table(['Tabel Dipulihkan', 'Jumlah Baris'], $summary);

        return self::SUCCESS;
    }
}
