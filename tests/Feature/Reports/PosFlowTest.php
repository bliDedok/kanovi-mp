<?php

namespace Tests\Feature\Reports;

use App\Models\Menu;
use App\Models\Payment;
use App\Models\StockMutation;
use App\Models\User;
use Database\Seeders\KanoviMasterSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PosFlowTest extends TestCase
{
    use RefreshDatabase;

    private function reference(string $file): array
    {
        $stream = fopen(base_path('docs/data-uji/'.$file.'.csv'), 'r');
        $keys = fgetcsv($stream, escape: '');
        $rows = [];
        while ($row = fgetcsv($stream, escape: '')) {
            $rows[] = array_combine($keys, $row);
        }
        fclose($stream);

        return $rows;
    }

    public function test_reference_from_register_to_owner(): void
    {
        $this->seed(KanoviMasterSeeder::class);
        $this->travelTo(now()->parse('2026-12-21 02:00:00 UTC'));
        $users = User::get()->keyBy('role');
        $this->actingAs($users['kasir']);
        $menus = Menu::pluck('code', 'name');
        $reference = $this->reference('transaksi-acuan');
        // Hanya tentukan ID kuitansi uji. Seluruh nilai dan status dihitung oleh aplikasi.
        $ids = array_column($reference, 'id_transaksi', 'id_pesanan');
        Payment::creating(function (Payment $payment) use ($ids) {
            $payment->transaction_code = $ids[$payment->order->client_order_id];
        });
        $paid = [];
        foreach ($reference as $row) {
            $this->travel(1)->minutes();
            $items = [];
            foreach (explode(', ', $row['rincian_item']) as $line) {
                [$qty,$name] = explode('x ', $line, 2);
                $items[] = ['menu_code' => $menus[$name], 'qty' => (int) $qty];
            }
            $id = $row['id_pesanan'];
            $code = $row['id_transaksi'];
            $cash = $row['metode'] === 'Tunai';
            $payload = ['client_order_id' => $id, 'items' => $items, 'payment_method' => $cash ? 'cash' : 'qris_manual'];
            if ($cash) {
                $payload['cash_received'] = 100000;
            }
            $order = $this->postJson('/api/v1/orders', $payload)->assertCreated()
                ->assertJsonPath('data.order_code', $id)->assertJsonPath('data.transaction_code', $code)
                ->assertJsonPath('data.total_amount', (int) $row['total_rp'])
                ->assertJsonPath('data.payment_status', $cash ? 'paid' : 'pending')->json('data');
            if ($id === 'ORD-03') {
                $this->postJson('/api/v1/orders', $payload)->assertOk()->assertJsonPath('meta.idempotent_replay', true)->assertJsonPath('data.transaction_code', $code);
            }
            $url = '/api/v1/payments/'.$code;
            if (! $cash && $code !== 'TRX-Q09') {
                $this->postJson($url.'/confirm')->assertOk()->assertJsonPath('data.payment_status', 'paid');
                if ($code === 'TRX-Q02') {
                    $this->postJson($url.'/confirm')->assertOk()->assertJsonPath('meta.idempotent_replay', true);
                }
            }
            if (in_array($id, ['ORD-09', 'ORD-10'])) {
                $this->postJson($url.'/cancel', ['reason' => 'Pembatalan sesuai skenario uji'])->assertOk();
            }
            if ($row['status_akhir'] === 'Terkonfirmasi') {
                $paid[$id] = $order;
                $this->getJson('/api/v1/receipts/'.$code)->assertOk()->assertJsonPath('data.total_amount', (int) $row['total_rp'])
                    ->assertJsonPath('data.order_code', $id)->assertJsonCount(count($items), 'data.items');
            }
        }
        foreach (['T01', 'T04', 'Q01', 'T09', 'Q03'] as $key) {
            $this->postJson('/api/v1/receipts/TRX-'.$key.'/reprint')->assertOk()->assertJsonPath('data.transaction_code', 'TRX-'.$key);
        }
        $this->assertDatabaseCount('orders', 20);
        $this->assertDatabaseCount('payments', 20);
        $this->artisan('kanovi:rekonsiliasi')->expectsOutputToContain('20 transaksi cocok')->assertSuccessful();

        $this->actingAs($users['barista']);
        $queue = $this->getJson('/api/v1/queue')->assertOk()->assertJsonCount(17, 'data')->json('data');
        $this->assertSame(array_keys($paid), array_column($queue, 'order_code'));
        foreach ($queue as $ticket) {
            $order = $paid[$ticket['order_code']];
            $this->assertSame($order['location_code'], $ticket['origin_location']);
            $this->assertSame(array_map(fn ($item) => array_intersect_key($item, array_flip(['menu_code', 'name', 'qty'])), $order['items']), $ticket['items']);
        }
        $ids = ['ORD-01', 'ORD-02', 'ORD-03', 'ORD-04', 'ORD-05', 'ORD-06', 'ORD-07', 'ORD-08', 'ORD-T06', 'ORD-Q04'];
        foreach ($ids as $id) {
            foreach (['in_progress', 'ready'] as $status) {
                $this->patchJson("/api/v1/queue/$id/status", ['order_status' => $status])->assertOk()->assertJsonPath('data.order_status', $status);
            }
        }
        $this->actingAs($users['kasir']);
        foreach ($ids as $id) {
            $this->get('/cashier/history?q='.$id)->assertOk()->assertSee($id)->assertSee('Siap diambil');
        }
        $this->actingAs($users['pemilik']);
        $this->getJson('/api/v1/owner/reports/summary')->assertOk()
            ->assertJsonPath('data.by_method.cash.paid_total', 452000)
            ->assertJsonPath('data.by_method.qris_manual.paid_total', 417000)
            ->assertJsonPath('data.by_method.cash.cancelled_total', 72000)
            ->assertJsonPath('data.by_method.qris_manual.cancelled_total', 52000)
            ->assertJsonPath('data.by_method.qris_manual.pending_total', 56000)
            ->assertJsonPath('data.grand_total_paid.amount', 869000)->assertJsonPath('data.grand_total_paid.count', 17);
        $this->assertSame(['BHN-02', 'BHN-04', 'BHN-05'], array_column($this->getJson('/api/v1/owner/inventory/alerts')->json('data'), 'ingredient_code'));

        $actual = StockMutation::with(['payment.order', 'ingredient'])->get()->keyBy(fn ($m) => $m->payment->transaction_code.'/'.$m->ingredient->code.'/'.$m->mutation_type);
        $this->assertDatabaseCount('stock_mutations', 78);
        foreach ($this->reference('mutasi-stok-acuan') as $row) {
            $type = $row['jenis_mutasi'] === 'PEMAKAIAN' ? 'usage' : 'cancel_correction';
            $key = $row['id_transaksi'].'/'.$row['id_bahan'].'/'.$type;
            $m = $actual->pull($key);
            $this->assertNotNull($m, $key);
            $this->assertSame($row['id_pesanan'], $m->payment->order->client_order_id);
            $this->assertSame($row['satuan'], $m->ingredient->unit);
            $this->assertSame(array_map(fn ($n) => number_format((float) $n, 2, '.', ''), [$row['saldo_sebelum'], $row['delta'], $row['saldo_sesudah']]), [$m->balance_before, $m->delta, $m->balance_after], $key);
        }
        $this->assertCount(0, $actual);
        $this->get('/owner?bahan=BHN-04')->assertOk()->assertSee('Rp 869.000')->assertSee('Koreksi batal')
            ->assertViewHas('stock', fn ($rows) => $rows->pluck('closing')->all() == [586, 520, 750, 210, 21, 13]);
    }
}
