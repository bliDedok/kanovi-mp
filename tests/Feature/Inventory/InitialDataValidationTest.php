<?php

namespace Tests\Feature\Inventory;

use App\Models\Ingredient;
use App\Models\Location;
use App\Models\Menu;
use App\Models\MenuRecipe;
use App\Models\Order;
use App\Models\Payment;
use App\Models\StockMutation;
use App\Models\User;
use Database\Seeders\KanoviMasterSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InitialDataValidationTest extends TestCase
{
    use RefreshDatabase;

    public function test_uat_initial_data_is_clean_complete_and_matches_reference_catalog(): void
    {
        $this->seed(KanoviMasterSeeder::class);

        // 1. Pastikan tidak ada sisa data transaksi uji integrasi di lingkungan UAT bersih
        $this->assertSame(0, Order::count());
        $this->assertSame(0, Payment::count());
        $this->assertSame(0, StockMutation::count());

        // 2. Validasi 2 lokasi & 3 akun uji
        $this->assertSame(['LOC-PUSAT', 'LOC-RESTART'], Location::orderBy('code')->pluck('code')->all());
        $this->assertSame(['barista_pusat', 'kasir_restart', 'owner_kanovi'], User::orderBy('username')->pluck('username')->all());

        // 3. Validasi 6 menu (harga & ketersediaan)
        $expectedMenus = [
            'MNU-01' => ['Americano Iced', 'Kopi', 20000],
            'MNU-02' => ['Kopi Susu Gula Aren', 'Kopi', 25000],
            'MNU-03' => ['Caffe Latte Iced', 'Kopi', 28000],
            'MNU-04' => ['Matcha Latte Iced', 'Non-Kopi', 30000],
            'MNU-05' => ['Butter Croissant', 'Makanan', 22000],
            'MNU-06' => ['Espresso Single', 'Kopi', 15000],
        ];
        $this->assertCount(6, Menu::all());
        foreach ($expectedMenus as $code => [$name, $cat, $price]) {
            $m = Menu::where('code', $code)->firstOrFail();
            $this->assertSame($name, $m->name);
            $this->assertSame($cat, $m->category);
            $this->assertSame($price, $m->price);
            $this->assertTrue($m->is_available);
        }

        // 4. Validasi 6 bahan baku (satuan, saldo awal, ambang minimum) & 15 baris resep
        $expectedIng = [
            'BHN-01' => ['g', 1000.0, 500.0],
            'BHN-02' => ['ml', 4000.0, 1000.0],
            'BHN-03' => ['ml', 1000.0, 500.0],
            'BHN-04' => ['g', 300.0, 210.0],
            'BHN-05' => ['pcs', 50.0, 25.0],
            'BHN-06' => ['pcs', 20.0, 10.0],
        ];
        foreach ($expectedIng as $code => [$unit, $stock, $min]) {
            $i = Ingredient::where('code', $code)->firstOrFail();
            $this->assertSame($unit, $i->unit);
            $this->assertEquals($stock, (float) $i->current_stock);
            $this->assertEquals($min, (float) $i->min_threshold);
        }
        $this->assertSame(15, MenuRecipe::count());
    }
}
