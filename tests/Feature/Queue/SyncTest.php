<?php

namespace Tests\Feature\Queue;

use App\Models\User;
use Database\Seeders\KanoviMasterSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SyncTest extends TestCase
{
    use RefreshDatabase;

    public function test_recovery_after_lost_response_and_ready_feedback(): void
    {
        $this->seed(KanoviMasterSeeder::class);
        $kasir = User::where('role', 'kasir')->firstOrFail();
        $this->actingAs($kasir);
        $order = ['client_order_id' => 'ORD-SYNC', 'items' => [['menu_code' => 'MNU-02', 'qty' => 2]], 'payment_method' => 'cash', 'cash_received' => 50000];
        $this->postJson('/api/v1/orders', $order)->assertCreated();
        $this->postJson('/api/v1/orders', $order)->assertOk()->assertJsonPath('meta.idempotent_replay', true);
        $this->actingAs(User::where('role', 'barista')->firstOrFail());
        $this->get('/barista')->assertSee('ORD-SYNC')->assertSee('js/sync.js');
        $this->getJson('/api/v1/queue')->assertJsonCount(1, 'data')->assertJsonPath('data.0.origin_location', 'LOC-RESTART');
        foreach (['in_progress', 'ready'] as $state) {
            $this->patchJson('/api/v1/queue/ORD-SYNC/status', ['order_status' => $state])->assertOk();
        }
        $this->actingAs($kasir)->get('/cashier/history')->assertSee('Siap diambil')->assertSee('ORD-SYNC')->assertSee('js/sync.js');
        $this->assertDatabaseCount('payments', 1);
        $this->assertDatabaseCount('stock_mutations', 4);
    }
}
