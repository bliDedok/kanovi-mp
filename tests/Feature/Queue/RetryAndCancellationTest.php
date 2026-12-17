<?php

namespace Tests\Feature\Queue;

use App\Models\User;
use Database\Seeders\KanoviMasterSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RetryAndCancellationTest extends TestCase
{
    use RefreshDatabase;

    public function test_lost_reply_replay_new_id_and_cancelled_ticket(): void
    {
        $this->seed(KanoviMasterSeeder::class);
        $users = User::get()->keyBy('role');
        $payload = ['client_order_id' => 'ORD-03', 'items' => [['menu_code' => 'MNU-03', 'qty' => 1], ['menu_code' => 'MNU-05', 'qty' => 1]], 'payment_method' => 'cash', 'cash_received' => 50000];
        $this->actingAs($users['kasir']);
        // Perangkat mengabaikan balasan pertama sesudah commit, lalu mengulang payload.
        $this->postJson('/api/v1/orders', $payload);
        $code = $this->postJson('/api/v1/orders', $payload)->assertOk()->assertJsonPath('meta.idempotent_replay', true)->json('data.transaction_code');
        $this->get('/cashier/history')->assertSee('ORD-03');
        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseCount('payments', 1);
        $this->assertDatabaseCount('stock_mutations', 4);
        $this->assertDatabaseHas('ingredients', ['code' => 'BHN-01', 'current_stock' => 982]);
        $this->actingAs($users['barista'])->getJson('/api/v1/queue')->assertJsonCount(1, 'data')->assertJsonPath('data.0.order_code', 'ORD-03');
        $payload['client_order_id'] = 'ORD-NEW';
        $this->actingAs($users['kasir'])->postJson('/api/v1/orders', $payload)->assertCreated();
        $this->getJson('/api/v1/queue')->assertJsonCount(2, 'data');
        $this->assertDatabaseCount('payments', 2);
        $this->assertDatabaseCount('stock_mutations', 8);
        $this->postJson('/api/v1/payments/'.$code.'/cancel', ['reason' => 'Uji koreksi'])->assertOk();
        $payload['client_order_id'] = 'ORD-03';
        $this->postJson('/api/v1/orders', $payload)->assertOk()->assertJsonPath('data.order_status', 'cancelled');
        $this->actingAs($users['barista'])->getJson('/api/v1/queue')->assertJsonCount(1, 'data')->assertJsonPath('data.0.order_code', 'ORD-NEW');
        $this->get('/barista')->assertOk()->assertSee('data-order="ORD-03" data-state="cancelled"', false)->assertDontSee('ORD-03/status');
        $this->patchJson('/api/v1/queue/ORD-03/status', ['order_status' => 'in_progress'])->assertConflict();
        $this->assertDatabaseHas('ingredients',['code' => 'BHN-01', 'current_stock' => 982]);
    }
}
