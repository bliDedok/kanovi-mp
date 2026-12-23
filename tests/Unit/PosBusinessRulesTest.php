<?php

namespace Tests\Unit;

use App\Models\Ingredient;
use App\Models\Menu;
use App\Models\StockMutation;
use App\Models\User;
use App\Services\Orders\OrderService;
use App\Services\Payments\PaymentService;
use Database\Seeders\KanoviMasterSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class PosBusinessRulesTest extends TestCase
{
    use RefreshDatabase;

    public function test_price_calculation_handles_quantity_changes_item_removal_and_grouping(): void
    {
        $this->seed(KanoviMasterSeeder::class);
        $kasir = User::where('username', 'kasir_restart')->firstOrFail();
        $orders = app(OrderService::class);

        // Penggabungan menu yang sama: 1x MNU-01 + 2x MNU-01 = 3x MNU-01 (60.000)
        $grouped = $orders->calculateLines([
            ['menu_code' => 'MNU-01', 'qty' => 1],
            ['menu_code' => 'MNU-01', 'qty' => 2],
        ]);
        $this->assertSame(60000, $grouped['total_amount']);
        $this->assertCount(1, $grouped['lines']);
        $this->assertSame(3, $grouped['lines'][0]['qty']);

        // Buat pesanan acuan ORD-05: 1x MNU-02 (25.000) + 2x MNU-05 (44.000) = 69.000
        $created = $orders->createOrReplay($kasir, [
            'client_order_id' => 'UNIT-ORD-05',
            'items' => [
                ['menu_code' => 'MNU-02', 'qty' => 1],
                ['menu_code' => 'MNU-05', 'qty' => 2],
            ],
        ]);
        $order = $created['order'];
        $this->assertSame(69000, $order->total_amount);

        // Ubah jumlah MNU-05 dari 2 -> 1 => 25.000 + 22.000 = 47.000
        $order = $orders->updateItems($kasir, $order, [
            ['menu_code' => 'MNU-02', 'qty' => 1],
            ['menu_code' => 'MNU-05', 'qty' => 1],
        ]);
        $this->assertSame(47000, $order->total_amount);

        // Hapus MNU-05 => tersisa 1x MNU-02 = 25.000
        $order = $orders->updateItems($kasir, $order, [
            ['menu_code' => 'MNU-02', 'qty' => 1],
        ]);
        $this->assertSame(25000, $order->total_amount);
        $this->assertCount(1, $order->items);
    }

    public function test_price_calculation_rejects_invalid_inputs(): void
    {
        $this->seed(KanoviMasterSeeder::class);
        $orders = app(OrderService::class);

        Menu::where('code', 'MNU-06')->update(['is_available' => false]);

        $invalidPayloads = [
            [],
            [['menu_code' => 'MNU-01', 'qty' => 0]],
            [['menu_code' => 'MNU-01', 'qty' => -2]],
            [['menu_code' => 'MNU-999', 'qty' => 1]],
            [['menu_code' => 'MNU-06', 'qty' => 1]],
            [['menu_code' => 'MNU-05', 'qty' => 999]],
        ];

        foreach ($invalidPayloads as $payload) {
            try {
                $orders->calculateLines($payload);
                $this->fail('Seharusnya menolak input tidak valid.');
            } catch (ValidationException $e) {
                $this->assertNotEmpty($e->errors());
            }
        }
    }

    public function test_qris_pending_confirmed_and_repeated_confirmation_transitions(): void
    {
        $this->seed(KanoviMasterSeeder::class);
        $kasir = User::where('username', 'kasir_restart')->firstOrFail();
        $payments = app(PaymentService::class);

        // 1. Checkout QRIS -> status pending, belum masuk antrean, belum potong stok
        $res = $payments->checkout($kasir, [
            'client_order_id' => 'UNIT-ORD-Q01',
            'payment_method' => 'qris_manual',
            'items' => [['menu_code' => 'MNU-02', 'qty' => 1]],
        ]);
        $payment = $res['order']->payment;

        $this->assertSame('pending', $payment->payment_status);
        $this->assertSame('pending_payment', $res['order']->order_status);
        $this->assertSame(0, StockMutation::count());
        $this->assertEquals(1000.0, (float) Ingredient::where('code', 'BHN-01')->value('current_stock'));

        // 2. Konfirmasi manual pertama -> paid, masuk antrean received, potong stok 1x
        $confirm1 = $payments->transition($kasir, $payment->transaction_code);
        $this->assertFalse($confirm1['idempotent_replay']);
        $this->assertSame('paid', $confirm1['payment']->payment_status);
        $this->assertSame('received', $confirm1['payment']->order->order_status);
        $this->assertSame(4, StockMutation::where('payment_id', $payment->id)->count());
        $this->assertEquals(982.0, (float) Ingredient::where('code', 'BHN-01')->value('current_stock'));

        // 3. Konfirmasi berulang -> idempotent_replay = true, tidak ada mutasi kedua
        $confirm2 = $payments->transition($kasir, $payment->transaction_code);
        $this->assertTrue($confirm2['idempotent_replay']);
        $this->assertSame(4, StockMutation::where('payment_id', $payment->id)->count());
        $this->assertEquals(982.0, (float) Ingredient::where('code', 'BHN-01')->value('current_stock'));
    }

    public function test_recipe_mutation_and_cancellation_correction_match_calculated_values(): void
    {
        $this->seed(KanoviMasterSeeder::class);
        $kasir = User::where('username', 'kasir_restart')->firstOrFail();
        $payments = app(PaymentService::class);

        // Skenario acuan TRX-T10: 2x MNU-02 + 1x MNU-05 = Rp 72.000
        $res = $payments->checkout($kasir, [
            'client_order_id' => 'UNIT-ORD-09',
            'payment_method' => 'cash',
            'cash_received' => 100000,
            'items' => [
                ['menu_code' => 'MNU-02', 'qty' => 2],
                ['menu_code' => 'MNU-05', 'qty' => 1],
            ],
        ]);
        $payment = $res['order']->payment;
        $this->assertSame(72000, $payment->amount);
        $this->assertSame(28000, $payment->change_amount);

        // Cocokkan saldo pasca-potong resep
        $this->assertEquals(964.0, (float) Ingredient::where('code', 'BHN-01')->value('current_stock'));
        $this->assertEquals(3700.0, (float) Ingredient::where('code', 'BHN-02')->value('current_stock'));
        $this->assertEquals(950.0, (float) Ingredient::where('code', 'BHN-03')->value('current_stock'));
        $this->assertEquals(48.0, (float) Ingredient::where('code', 'BHN-05')->value('current_stock'));
        $this->assertEquals(19.0, (float) Ingredient::where('code', 'BHN-06')->value('current_stock'));

        // Batalkan transaksi -> mutasi koreksi mengembalikan saldo tepat ke awal
        $cancelled = $payments->transition($kasir, $payment->transaction_code, 'Uji koreksi unit');
        $this->assertSame('cancelled', $cancelled['payment']->payment_status);
        $this->assertSame('cancelled', $cancelled['payment']->order->order_status);

        $this->assertEquals(1000.0, (float) Ingredient::where('code', 'BHN-01')->value('current_stock'));
        $this->assertEquals(4000.0, (float) Ingredient::where('code', 'BHN-02')->value('current_stock'));
        $this->assertEquals(1000.0, (float) Ingredient::where('code', 'BHN-03')->value('current_stock'));
        $this->assertEquals(50.0, (float) Ingredient::where('code', 'BHN-05')->value('current_stock'));
        $this->assertEquals(20.0, (float) Ingredient::where('code', 'BHN-06')->value('current_stock'));
        $this->assertSame(10, StockMutation::where('payment_id', $payment->id)->count());

        // Pembatalan kedua ditolak (409) agar koreksi tidak tercatat ganda
        $this->expectException(HttpException::class);
        $payments->transition($kasir, $payment->transaction_code, 'Batal ganda');
    }

    public function test_stock_alert_evaluates_above_at_and_below_threshold_and_recovers(): void
    {
        $this->seed(KanoviMasterSeeder::class);
        $cup = Ingredient::where('code', 'BHN-05')->firstOrFail(); // min_threshold = 25

        $cup->update(['current_stock' => 26]);
        $this->assertFalse($cup->fresh()->isLowStock());

        $cup->update(['current_stock' => 25]);
        $this->assertTrue($cup->fresh()->isLowStock());

        $cup->update(['current_stock' => 21]);
        $this->assertTrue($cup->fresh()->isLowStock());

        $cup->update(['current_stock' => 30]);
        $this->assertFalse($cup->fresh()->isLowStock());
    }
}
