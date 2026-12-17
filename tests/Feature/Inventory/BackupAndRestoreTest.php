<?php

namespace Tests\Feature\Inventory;

use App\Models\Ingredient;
use Database\Seeders\KanoviMasterSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class BackupAndRestoreTest extends TestCase
{
    use RefreshDatabase;

    public function test_backup_and_restore_to_separate_target_preserves_counts_and_stock_balances(): void
    {
        $this->seed(KanoviMasterSeeder::class);

        $backupFile = storage_path('framework/testing/kanovi_backup_test.json');
        File::delete($backupFile);

        // 1. Buat cadangan dari data contoh
        $this->artisan('kanovi:backup', ['--output' => $backupFile])
            ->expectsOutputToContain('Cadangan KANOVI berhasil dibuat')
            ->assertExitCode(0);

        $this->assertFileExists($backupFile);

        // 2. Pastikan restore menolak jika nama target sama dengan sumber
        $sourceDb = config('database.connections.'.config('database.default').'.database');
        $this->artisan('kanovi:restore', [
            'file' => $backupFile,
            '--target-db' => $sourceDb,
        ])->expectsOutputToContain('Pemulihan ditolak')
          ->assertExitCode(1);

        // 3. Kosongkan tabel untuk menyimulasikan basis data uji tujuan yang terpisah
        DB::table('menu_recipes')->delete();
        DB::table('menus')->delete();
        DB::table('ingredients')->delete();
        DB::table('users')->delete();
        DB::table('locations')->delete();
        $this->assertDatabaseCount('ingredients', 0);

        // 4. Pulihkan ke target terpisah
        $this->artisan('kanovi:restore', [
            'file' => $backupFile,
            '--target-db' => 'kanovi_pos_restore_test',
        ])->expectsOutputToContain('Pemulihan selesai ke tujuan terpisah')
          ->assertExitCode(0);

        // 5. Verifikasi jumlah baris dan saldo bahan pembanding
        $this->assertDatabaseCount('locations', 2);
        $this->assertDatabaseCount('users', 3);
        $this->assertDatabaseCount('menus', 6);
        $this->assertDatabaseCount('ingredients', 6);
        $this->assertDatabaseCount('menu_recipes', 15);

        $this->assertEquals(1000.0, (float) Ingredient::where('code', 'BHN-01')->value('current_stock'));
        $this->assertEquals(4000.0, (float) Ingredient::where('code', 'BHN-02')->value('current_stock'));
        $this->assertEquals(50.0, (float) Ingredient::where('code', 'BHN-05')->value('current_stock'));

        File::delete($backupFile);
    }
}
