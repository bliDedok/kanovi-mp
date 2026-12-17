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
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SchemaAndSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_master_seeder_loads_expected_row_counts_and_recipes(): void
    {
        $this->seed(KanoviMasterSeeder::class);

        $this->assertDatabaseCount('locations', 2);
        $this->assertDatabaseCount('users', 3);
        $this->assertDatabaseCount('menus', 6);
        $this->assertDatabaseCount('ingredients', 6);
        $this->assertDatabaseCount('menu_recipes', 15);

        $kopiSusu = Menu::where('code', 'MNU-02')->with('recipes.ingredient')->firstOrFail();
        $this->assertSame(25000, $kopiSusu->price);
        $this->assertCount(4, $kopiSusu->recipes);

        $recipeByCode = $kopiSusu->recipes->mapWithKeys(
            fn (MenuRecipe $r) => [$r->ingredient->code => (float) $r->quantity_required]
        )->all();

        $this->assertEquals([
            'BHN-01' => 18.0,
            'BHN-02' => 150.0,
            'BHN-03' => 25.0,
            'BHN-05' => 1.0,
        ], $recipeByCode);

        $freshMilk = Ingredient::where('code', 'BHN-02')->firstOrFail();
        $this->assertSame('ml', $freshMilk->unit);
        $this->assertEquals(4000.0, (float) $freshMilk->current_stock);
        $this->assertEquals(1000.0, (float) $freshMilk->min_threshold);
    }

    public function test_duplicate_client_order_id_is_rejected_by_database_unique_constraint(): void
    {
        $this->seed(KanoviMasterSeeder::class);

        $restart = Location::where('code', 'LOC-RESTART')->firstOrFail();
        $kasir = User::where('username', 'kasir_restart')->firstOrFail();

        Order::create([
            'client_order_id' => 'ORD-01',
            'location_id' => $restart->id,
            'cashier_id' => $kasir->id,
            'order_status' => 'received',
            'total_amount' => 20000,
        ]);

        $this->expectException(QueryException::class);

        Order::create([
            'client_order_id' => 'ORD-01',
            'location_id' => $restart->id,
            'cashier_id' => $kasir->id,
            'order_status' => 'received',
            'total_amount' => 20000,
        ]);
    }

    public function test_duplicate_payment_or_stock_mutation_key_is_rejected(): void
    {
        $this->seed(KanoviMasterSeeder::class);

        $restart = Location::where('code', 'LOC-RESTART')->firstOrFail();
        $kasir = User::where('username', 'kasir_restart')->firstOrFail();
        $bhn01 = Ingredient::where('code', 'BHN-01')->firstOrFail();

        $order = Order::create([
            'client_order_id' => 'ORD-03',
            'location_id' => $restart->id,
            'cashier_id' => $kasir->id,
            'order_status' => 'received',
            'total_amount' => 50000,
        ]);

        $payment = Payment::create([
            'order_id' => $order->id,
            'transaction_code' => 'TRX-T03',
            'payment_method' => 'cash',
            'payment_status' => 'paid',
            'amount' => 50000,
            'cash_received' => 50000,
            'change_amount' => 0,
            'confirmed_by' => $kasir->id,
            'confirmed_at' => now(),
        ]);

        StockMutation::create([
            'mutation_key' => 'TRX-T03:BHN-01:usage',
            'ingredient_id' => $bhn01->id,
            'payment_id' => $payment->id,
            'mutation_type' => 'usage',
            'delta' => -18.00,
            'balance_before' => 1000.00,
            'balance_after' => 982.00,
            'actor_id' => $kasir->id,
            'note' => 'Pemakaian resep TRX-T03',
        ]);

        $this->expectException(QueryException::class);

        StockMutation::create([
            'mutation_key' => 'TRX-T03:BHN-01:usage',
            'ingredient_id' => $bhn01->id,
            'payment_id' => $payment->id,
            'mutation_type' => 'usage',
            'delta' => -18.00,
            'balance_before' => 982.00,
            'balance_after' => 964.00,
            'actor_id' => $kasir->id,
            'note' => 'Duplikat yang harus ditolak',
        ]);
    }
}
