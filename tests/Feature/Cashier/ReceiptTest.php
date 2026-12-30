<?php

namespace Tests\Feature\Cashier;

use App\Models\Menu;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Support\BuildsCashierHistory;
use Tests\TestCase;

class ReceiptTest extends TestCase
{
    use BuildsCashierHistory, RefreshDatabase;

    public function test_digital_receipts_match_the_five_print_scenarios(): void
    {
        $this->travelTo(Carbon::parse('2026-12-18 05:05:00', 'UTC'));
        $this->prepareHistory();
        $this->actingAs(User::where('role', 'kasir')->firstOrFail());

        $cases = [
            'T01' => ['ORD-01', 'Americano Iced', '1 × Rp 20.000', 'Rp 20.000', 'Total', 'Rp 20.000', 'Lunas · Tunai'],
            'T04' => ['ORD-04', 'Matcha Latte Iced', '1 × Rp 30.000', 'Rp 30.000', 'Total', 'Rp 30.000', 'Lunas · Tunai'],
            'Q01' => ['ORD-06', 'Kopi Susu Gula Aren', '1 × Rp 25.000', 'Rp 25.000', 'Total', 'Rp 25.000', 'Lunas · QRIS manual'],
            'T09' => ['ORD-T09', 'Caffe Latte Iced', '2 × Rp 28.000', 'Rp 56.000', 'Total', 'Rp 56.000', 'Lunas · Tunai'],
            'Q03' => ['ORD-08', 'Americano Iced', '1 × Rp 20.000', 'Rp 20.000', 'Butter Croissant', '2 × Rp 22.000', 'Rp 44.000', 'Total', 'Rp 64.000', 'Lunas · QRIS manual'],
        ];

        foreach ($cases as $key => $details) {
            $order = array_shift($details);
            $code = 'TRX-'.$key;
            $receipt = $this->get(route('receipts.show', $code))->assertOk();
            $receipt->assertSeeTextInOrder(['18/12/2026 13:05 WITA', $order, $code, ...$details]);
            $receipt->assertDontSeeText('Rp 0');
        }
    }

    public function test_five_receipts_use_snapshots_and_reprints_only_add_audit_events(): void
    {
        $this->prepareHistory();
        $this->actingAs(User::where('role', 'kasir')->firstOrFail());
        Menu::where('code', 'MNU-01')->update(['name' => 'Nama baru', 'price' => 50000]);
        $this->get('/receipts/TRX-T01')->assertOk()->assertSee('Americano Iced')->assertSee('Rp 20.000')->assertDontSee('Nama baru');
        foreach (['T01' => 20000, 'T04' => 30000, 'Q01' => 25000, 'T09' => 56000, 'Q03' => 64000] as $key => $total) {
            $url = '/api/v1/receipts/TRX-'.$key;
            $data = $this->getJson($url)->assertOk()->assertJsonPath('data.total_amount', $total)->json('data');
            $this->postJson($url.'/reprint')->assertOk()->assertJsonPath('data.is_reprint', true)
                ->assertJsonPath('data.transaction_code', $data['transaction_code'])->assertJsonPath('data.items', $data['items']);
        }
        $this->assertSame(869000, (int) Payment::where('payment_status', 'paid')->sum('amount'));
        $this->assertDatabaseCount('payments', 20);
        $this->assertDatabaseCount('stock_mutations', 0);
        $this->assertDatabaseHas('audit_logs', ['action' => 'receipt.reprint', 'entity_id' => 'TRX-Q03']);
        foreach (['Q09', 'T10'] as $code) {
            $this->getJson('/api/v1/receipts/TRX-'.$code)->assertConflict();
        }
        $this->actingAs(User::where('role', 'pemilik')->firstOrFail())->getJson($url)->assertOk();
        $this->postJson($url.'/reprint')->assertForbidden();
        $this->actingAs(User::where('role', 'barista')->firstOrFail())->getJson($url)->assertForbidden();
    }
}
