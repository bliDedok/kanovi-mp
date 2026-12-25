<?php

namespace Tests\Feature\Inventory;

use App\Models\Ingredient;
use App\Models\StockMutation;
use App\Models\User;
use App\Services\Payments\PaymentService;
use Database\Seeders\KanoviMasterSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ConcurrentStockM07Test extends TestCase
{
    use RefreshDatabase;

    public function test_m07_two_orders_sharing_ingredients_deduct_exact_combined_amounts(): void
    {
        $this->seed(KanoviMasterSeeder::class);
        $kasir = User::where('username', 'kasir_restart')->firstOrFail();
        $payments = app(PaymentService::class);

        // Saldo awal acuan (#3): BHN-01=1000g, BHN-02=4000ml, BHN-03=1000ml, BHN-05=50pcs
        // Pesanan 1 (TRX-Q07 / ORD-Q07): 2x MNU-02 + 1x MNU-03
        //   Kebutuhan: BHN-01 = 54g, BHN-02 = 480ml, BHN-03 = 50ml, BHN-05 = 3pcs
        // Pesanan 2 (TRX-Q08 / ORD-Q08): 1x MNU-02 + 1x MNU-01
        //   Kebutuhan: BHN-01 = 36g, BHN-02 = 150ml, BHN-03 = 25ml, BHN-05 = 2pcs
        // Total gabungan: BHN-01 = -90g (910), BHN-02 = -630ml (3370), BHN-03 = -75ml (925), BHN-05 = -5pcs (45)

        $r1 = $payments->checkout($kasir, [
            'client_order_id' => 'ORD-Q07',
            'payment_method' => 'qris_manual',
            'items' => [
                ['menu_code' => 'MNU-02', 'qty' => 2],
                ['menu_code' => 'MNU-03', 'qty' => 1],
            ],
        ]);
        $r2 = $payments->checkout($kasir, [
            'client_order_id' => 'ORD-Q08',
            'payment_method' => 'qris_manual',
            'items' => [
                ['menu_code' => 'MNU-02', 'qty' => 1],
                ['menu_code' => 'MNU-01', 'qty' => 1],
            ],
        ]);

        $p1 = $r1['order']->payment;
        $p2 = $r2['order']->payment;

        // Konfirmasi kedua transaksi secara beruntun/serentak (row locking lockForUpdate)
        $c1 = $payments->transition($kasir, $p1->transaction_code);
        $c2 = $payments->transition($kasir, $p2->transaction_code);

        $this->assertSame('paid', $c1['payment']->payment_status);
        $this->assertSame('paid', $c2['payment']->payment_status);

        // Setiap pesanan menghasilkan tepat 1 set mutasi usage per bahan
        $this->assertSame(4, StockMutation::where('payment_id', $p1->id)->where('mutation_type', 'usage')->count());
        $this->assertSame(4, StockMutation::where('payment_id', $p2->id)->where('mutation_type', 'usage')->count());

        // Verifikasi saldo akhir tepat = saldo awal - pemakaian gabungan
        $this->assertEquals(910.0, (float) Ingredient::where('code', 'BHN-01')->value('current_stock'));
        $this->assertEquals(3370.0, (float) Ingredient::where('code', 'BHN-02')->value('current_stock'));
        $this->assertEquals(925.0, (float) Ingredient::where('code', 'BHN-03')->value('current_stock'));
        $this->assertEquals(45.0, (float) Ingredient::where('code', 'BHN-05')->value('current_stock'));
    }
}
