<?php

namespace Tests\Feature\Queue;

use App\Models\User;
use Database\Seeders\KanoviMasterSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QueueTest extends TestCase
{
    use RefreshDatabase;

    public function test_pusat_receives_paid_orders_in_sequence_and_only_valid_transitions(): void
    {
        $this->seed(KanoviMasterSeeder::class);
        $this->actingAs(User::where('role', 'kasir')->firstOrFail());
        foreach (['B', 'A', 'C', 'D'] as $key) {
            $payload = ['client_order_id' => 'ORD-'.$key, 'items' => [['menu_code' => 'MNU-01', 'qty' => 2]]];
            $code = $this->postJson('/api/v1/orders', $payload + ($key === 'C' ? ['payment_method' => 'qris_manual'] : ['payment_method' => 'cash', 'cash_received' => 50000]))->assertCreated()->json('data.transaction_code');
        }
        $this->postJson("/api/v1/payments/$code/cancel", ['reason' => 'Batal uji'])->assertOk();
        $this->get('/barista')->assertForbidden();
        $this->getJson('/api/v1/queue')->assertOk();
        $this->actingAs(User::where('role', 'barista')->firstOrFail());
        $this->getJson('/api/v1/queue?location=LOC-PUSAT')->assertJsonCount(2, 'data')->assertJsonPath('data.0.order_code', 'ORD-B')->assertJsonPath('data.0.items.0.qty', 2)->assertJsonPath('data.1.order_code', 'ORD-A');
        $this->get('/barista')->assertOk()->assertSeeInOrder(['ORD-B', 'ORD-A'])->assertDontSee('ORD-C')->assertSee('data-order="ORD-D" data-state="cancelled"', false)->assertDontSee('ORD-D/status');
        $this->patchJson('/api/v1/queue/ORD-D/status', ['order_status' => 'in_progress'])->assertConflict();
        $url = '/api/v1/queue/ORD-B/status';
        $this->patchJson($url, ['order_status' => 'ready'])->assertConflict();
        $this->patchJson($url, ['order_status' => 'in_progress'])->assertOk();
        $this->patchJson($url, ['order_status' => 'ready'])->assertOk();
        $this->getJson('/api/v1/queue')->assertJsonPath('data.0.order_status', 'ready');
        $this->get('/cashier/history')->assertForbidden();
    }
}
