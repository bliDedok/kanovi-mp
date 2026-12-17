<?php

namespace Tests\Feature\Inventory;

use App\Models\Ingredient;
use App\Models\Location;
use App\Models\Menu;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\StockMutation;
use App\Models\User;
use Database\Seeders\KanoviMasterSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class RestoreVerificationM02Test extends TestCase
{
    use RefreshDatabase;

    public function test_m02_full_restore_verification_with_sample_transaction_and_app_read(): void
    {
        // 1. Siapkan data sumber: master data (#3/#8) + 1 sampel transaksi lengkap (ORD-01 / TRX-T01)
        $this->seed(KanoviMasterSeeder::class);

        $restart = Location::where('code', 'LOC-RESTART')->firstOrFail();
        $kasir = User::where('username', 'kasir_restart')->firstOrFail();
        $mnu01 = Menu::where('code', 'MNU-01')->firstOrFail();
        $bhn01 = Ingredient::where('code', 'BHN-01')->firstOrFail();
        $bhn05 = Ingredient::where('code', 'BHN-05')->firstOrFail();

        $order = Order::create([
            'client_order_id' => 'ORD-01',
            'location_id' => $restart->id,
            'cashier_id' => $kasir->id,
            'order_status' => 'received',
            'total_amount' => 20000,
            'queued_at' => now(),
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'menu_id' => $mnu01->id,
            'menu_name_snapshot' => $mnu01->name,
            'qty' => 1,
            'unit_price_snapshot' => 20000,
            'subtotal' => 20000,
        ]);

        $payment = Payment::create([
            'order_id' => $order->id,
            'transaction_code' => 'TRX-T01',
            'payment_method' => 'cash',
            'payment_status' => 'paid',
            'amount' => 20000,
            'cash_received' => 50000,
            'change_amount' => 30000,
            'confirmed_by' => $kasir->id,
            'confirmed_at' => now(),
        ]);

        StockMutation::create([
            'mutation_key' => 'TRX-T01:BHN-01:usage',
            'ingredient_id' => $bhn01->id,
            'payment_id' => $payment->id,
            'mutation_type' => 'usage',
            'delta' => -18.00,
            'balance_before' => 1000.00,
            'balance_after' => 982.00,
            'actor_id' => $kasir->id,
            'note' => 'Pemakaian sampel M02 TRX-T01',
        ]);
        $bhn01->update(['current_stock' => 982.00]);

        StockMutation::create([
            'mutation_key' => 'TRX-T01:BHN-05:usage',
            'ingredient_id' => $bhn05->id,
            'payment_id' => $payment->id,
            'mutation_type' => 'usage',
            'delta' => -1.00,
            'balance_before' => 50.00,
            'balance_after' => 49.00,
            'actor_id' => $kasir->id,
            'note' => 'Pemakaian sampel M02 TRX-T01',
        ]);
        $bhn05->update(['current_stock' => 49.00]);

        // 2. Buat cadangan menggunakan perintah 3.1.2
        $backupFile = storage_path('framework/testing/m02_sample_backup.json');
        File::delete($backupFile);

        $this->artisan('kanovi:backup', ['--output' => $backupFile])->assertExitCode(0);
        $this->assertFileExists($backupFile);

        // 3. Verifikasi pengaman: menolak restore ke database sumber yang sama
        $sourceDb = config('database.connections.'.config('database.default').'.database');
        $this->artisan('kanovi:restore', [
            'file' => $backupFile,
            '--target-db' => $sourceDb,
        ])->assertExitCode(1);

        // 4. Simulasikan basis data tujuan kosong terpisah lalu pulihkan
        foreach (['audit_logs', 'stock_mutations', 'payments', 'order_items', 'orders', 'menu_recipes', 'menus', 'ingredients', 'users', 'locations'] as $t) {
            DB::table($t)->delete();
        }

        $this->artisan('kanovi:restore', [
            'file' => $backupFile,
            '--target-db' => 'kanovi_pos_restore_test',
        ])->assertExitCode(0);

        // 5. Bandingkan skema, jumlah baris, sampel transaksi, relasi resep, dan saldo stok
        foreach (['locations', 'users', 'menus', 'ingredients', 'menu_recipes', 'orders', 'order_items', 'payments', 'stock_mutations', 'audit_logs'] as $table) {
            $this->assertTrue(Schema::hasTable($table), "Tabel {$table} harus ada setelah pemulihan.");
        }

        $this->assertDatabaseCount('locations', 2);
        $this->assertDatabaseCount('users', 3);
        $this->assertDatabaseCount('menus', 6);
        $this->assertDatabaseCount('ingredients', 6);
        $this->assertDatabaseCount('menu_recipes', 15);
        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseCount('order_items', 1);
        $this->assertDatabaseCount('payments', 1);
        $this->assertDatabaseCount('stock_mutations', 2);

        $restoredPayment = Payment::where('transaction_code', 'TRX-T01')->with('order.items')->firstOrFail();
        $this->assertSame(20000, $restoredPayment->amount);
        $this->assertSame('paid', $restoredPayment->payment_status);
        $this->assertSame('ORD-01', $restoredPayment->order->client_order_id);
        $this->assertCount(1, $restoredPayment->order->items);

        $this->assertCount(4, Menu::where('code', 'MNU-02')->firstOrFail()->recipes);
        $this->assertEquals(982.0, (float) Ingredient::where('code', 'BHN-01')->value('current_stock'));
        $this->assertEquals(49.0, (float) Ingredient::where('code', 'BHN-05')->value('current_stock'));

        // 6. Hubungkan aplikasi uji ke hasil pemulihan dan baca kembali melalui endpoint HTTP
        $this->get('/')->assertStatus(200)->assertSee('KANOVI POS');
        $this->getJson('/health')->assertStatus(200)->assertJsonPath('db_connected', true);

        File::delete($backupFile);
    }
}
