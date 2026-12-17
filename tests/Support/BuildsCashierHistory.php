<?php

namespace Tests\Support;

use App\Models\Menu;
use App\Models\Payment;
use App\Models\User;
use App\Services\Orders\OrderService;
use Database\Seeders\KanoviMasterSeeder;

trait BuildsCashierHistory
{
    // Simulasi status pembayaran. Harga dan subtotal berasal dari layanan pesanan tim.
    private function prepareHistory(): void
    {
        $this->seed(KanoviMasterSeeder::class);
        $cashier = User::where('role', 'kasir')->firstOrFail();
        $menus = Menu::pluck('code', 'name');
        $file = fopen(base_path('docs/data-uji/transaksi-acuan.csv'), 'r');
        $header = fgetcsv($file, escape: '');
        while ($fields = fgetcsv($file, escape: '')) {
            $row = array_combine($header, $fields);
            $items = [];
            foreach (explode(', ', $row['rincian_item']) as $detail) {
                [$count, $menu] = explode('x ', $detail, 2);
                $items[] = ['menu_code' => $menus[$menu], 'qty' => (int) $count];
            }
            $order = app(OrderService::class)->createOrReplay($cashier, [
                'client_order_id' => $row['id_pesanan'], 'items' => $items,
            ])['order'];
            $this->assertSame((int) $row['total_rp'], $order->total_amount);
            $code = $row['id_transaksi'];
            $status = match ($code) {
                'TRX-Q09' => 'pending',
                'TRX-T10', 'TRX-Q10' => 'cancelled',
                default => 'paid',
            };
            Payment::create([
                'transaction_code' => $code, 'order_id' => $order->id,
                'payment_method' => str_starts_with($code, 'TRX-Q') ? 'qris_manual' : 'cash',
                'payment_status' => $status, 'amount' => $order->total_amount,
                'confirmed_at' => $status === 'pending' ? null : now(),
                'cancelled_at' => $status === 'cancelled' ? now() : null,
            ]);
        }
        fclose($file);
    }
}
