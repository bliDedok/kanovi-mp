<?php

namespace Tests\Feature\Receipts;

use App\Models\AuditLog;
use App\Models\Order;
use App\Models\Payment;
use App\Models\StockMutation;
use App\Models\User;
use App\Services\Payments\PaymentService;
use Database\Seeders\KanoviMasterSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PrinterDisruptionM06Test extends TestCase
{
    use RefreshDatabase;

    public function test_m06_digital_receipt_and_reprint_after_printer_disconnect_do_not_duplicate_data(): void
    {
        $this->seed(KanoviMasterSeeder::class);
        $kasir = User::where('username', 'kasir_restart')->firstOrFail();
        $payments = app(PaymentService::class);

        // Skenario PRT-05 (ORD-08): 1x Americano Iced (20.000) + 2x Butter Croissant (44.000) = 64.000
        $res = $payments->checkout($kasir, [
            'client_order_id' => 'ORD-08',
            'payment_method' => 'cash',
            'cash_received' => 100000,
            'items' => [
                ['menu_code' => 'MNU-01', 'qty' => 1],
                ['menu_code' => 'MNU-05', 'qty' => 2],
            ],
        ]);
        $txCode = $res['order']->payment->transaction_code;

        $ordersBefore = Order::count();
        $paymentsBefore = Payment::count();
        $salesBefore = (int) Payment::where('payment_status', 'paid')->sum('amount');
        $mutationsBefore = StockMutation::count();

        // 1. Saat printer Bluetooth terputus, struk digital tetap dapat dibuka
        $this->actingAs($kasir)
            ->get(route('receipts.show', $txCode))
            ->assertStatus(200)
            ->assertSee('ORD-08')
            ->assertSee($txCode)
            ->assertSeeTextInOrder(['Total', 'Rp 64.000', 'Lunas · Tunai', 'Diterima', 'Rp 100.000', 'Kembali', 'Rp 36.000'])
            ->assertSee('Cetak ulang');

        // 2. Setelah printer disambungkan kembali, lakukan cetak ulang dari transaksi yang sama
        $this->actingAs($kasir)
            ->postJson(route('receipts.reprint', $txCode))
            ->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.order_code', 'ORD-08')
            ->assertJsonPath('data.total_amount', 64000)
            ->assertJsonPath('data.is_reprint', true);

        // 3. Pastikan jumlah transaksi, pesanan, penjualan, dan mutasi stok TIDAK bertambah
        $this->assertSame($ordersBefore, Order::count());
        $this->assertSame($paymentsBefore, Payment::count());
        $this->assertSame($salesBefore, (int) Payment::where('payment_status', 'paid')->sum('amount'));
        $this->assertSame($mutationsBefore, StockMutation::count());
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'receipt.reprint',
            'entity_id' => $txCode,
        ]);
    }
}
