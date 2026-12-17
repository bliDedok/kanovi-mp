<?php

namespace Tests\Feature\Reports;

use App\Models\Ingredient;
use App\Models\StockMutation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\BuildsCashierHistory;
use Tests\TestCase;

class OwnerDashboardTest extends TestCase
{
    use BuildsCashierHistory, RefreshDatabase;

    public function test_wita_period_and_status_drill_down(): void
    {
        $this->travelTo(now()->parse('2026-12-20 16:00:00 UTC'));
        $this->prepareHistory();
        $this->actingAs(User::where('role', 'pemilik')->firstOrFail());
        $this->get('/owner?method=qris_manual&status=pending')->assertOk()->assertSee('Rp 869.000')->assertSee('TRX-Q09')->assertDontSee('TRX-T01');
        $this->getJson('/api/v1/owner/reports/summary')->assertOk()->assertJsonPath('data.period.from', '2026-12-21')->assertJsonPath('data.grand_total_paid.count', 17)->assertJsonPath('data.by_method.cash.paid_total', 452000)->assertJsonPath('data.by_method.qris_manual.paid_total', 417000);
        $this->get('/owner?from=2026-12-20&to=2026-12-20')->assertOk()->assertSee('Belum ada transaksi');
        $this->getJson('/api/v1/owner/reports/summary?from=2026-12-21&to=2026-12-20')->assertUnprocessable();
        $this->actingAs(User::where('role', 'kasir')->firstOrFail())->getJson('/api/v1/owner/reports/summary')->assertForbidden();
    }

    public function test_later_adjustment_does_not_change_past_balance(): void
    {
        $this->prepareHistory();
        $this->actingAs(User::where('role', 'pemilik')->firstOrFail());
        $i = Ingredient::firstOrFail();
        $before = (float) $i->current_stock;
        $i->update(['current_stock' => $before + 10]);
        StockMutation::create(['ingredient_id' => $i->id, 'mutation_key' => 'test-adjust', 'actor_id' => auth()->id(), 'mutation_type' => 'adjustment', 'delta' => 10, 'balance_before' => $before, 'balance_after' => $before + 10, 'created_at' => now()]);
        $this->get('/owner?bahan='.$i->code)->assertOk()->assertSee('test-adjust');
        $day = now('Asia/Makassar')->subDay()->toDateString();
        $this->get("/owner?from=$day&to=$day")->assertViewHas('stock', fn ($s) => $s->first()['closing'] == $before);
    }
}
