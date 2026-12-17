<?php

namespace App\Console\Commands;

use App\Models\Ingredient;
use App\Models\Menu;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CheckPos extends Command
{
    protected $signature = 'kanovi:cek';

    protected $description = 'Periksa prasyarat demo tanpa mengubah akun, saldo, atau transaksi';

    public function handle(): int
    {
        $issues = [];
        if (! config('app.key')) {
            $issues[] = 'Kunci aplikasi belum tersedia.';
        }
        foreach (['css/kanovi.css', 'js/cashier.js', 'js/sync.js', 'vendor/bootstrap/bootstrap.min.css', 'vendor/bootstrap/bootstrap.bundle.min.js'] as $file) {
            if (! is_readable(public_path($file))) {
                $issues[] = 'Aset tidak ditemukan · '.$file;
            }
        }
        try {
            $this->line('Laravel '.app()->version().' · PHP '.PHP_VERSION.' · '.DB::connection()->getDriverName());
            foreach (['users', 'locations', 'menus', 'ingredients', 'menu_recipes', 'orders', 'order_items', 'payments', 'stock_mutations', 'audit_logs'] as $table) {
                if (! Schema::hasTable($table)) {
                    $issues[] = 'Tabel belum tersedia · '.$table;
                }
            }
            if (! $issues) {
                $roles = User::where('is_active', true)->pluck('role')->all();
                foreach (array_diff(['kasir', 'barista', 'pemilik'], $roles) as $role) {
                    $issues[] = 'Akun aktif belum ada · '.$role;
                }
                if (! Menu::where('is_available', true)->exists()) {
                    $issues[] = 'Belum ada menu yang aktif.';
                }
                if (Menu::where('is_available', true)->doesntHave('recipes')->exists()) {
                    $issues[] = 'Ada menu aktif tanpa resep.';
                }
                if (! Ingredient::exists() || Ingredient::where('current_stock', '<', 0)->exists()) {
                    $issues[] = 'Periksa data dan saldo bahan.';
                }
                $this->line(Menu::count().' menu · '.Ingredient::count().' bahan · '.DB::table('payments')->count().' pembayaran tersimpan');
            }
        } catch (\Throwable $e) {
            $issues[] = 'Basis data tidak dapat dibaca. Periksa layanan, akses, konfigurasi dan migrasi.';
        }
        foreach ($issues as $issue) {
            $this->error($issue);
        }
        if ($issues) {
            return self::FAILURE;
        }
        $this->info('Aset lokal, tabel, akun aktif dan resep tersedia.');

        return self::SUCCESS;
    }
}
