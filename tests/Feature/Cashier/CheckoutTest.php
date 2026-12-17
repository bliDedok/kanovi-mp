<?php

namespace Tests\Feature\Cashier;

use App\Models\Ingredient;
use App\Models\User;
use Database\Seeders\KanoviMasterSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CheckoutTest extends TestCase
{
    use RefreshDatabase;

    private array $payload = ['client_order_id' => 'ORD-A', 'items' => [['menu_code' => 'MNU-01', 'qty' => 1]]];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(KanoviMasterSeeder::class);
        $this->actingAs(User::where('role', 'kasir')->firstOrFail());
    }

    public function test_cash_is_atomic_and_can_be_replayed_but_not_overwritten(): void
    {
        $this->postJson('/api/v1/orders', $this->payload + ['payment_method' => 'cash', 'cash_received' => 1])->assertUnprocessable();
        $this->assertDatabaseCount('orders', 0);
        $input = $this->payload + ['payment_method' => 'cash', 'cash_received' => 50000];
        $code = $this->postJson('/api/v1/orders', $input)->assertCreated()->assertJsonPath('data.change_amount', 30000)->assertJsonPath('data.order_status', 'received')->json('data.transaction_code');
        $this->postJson('/api/v1/orders', $input)->assertOk()->assertJsonPath('meta.idempotent_replay', true);
        $input['items'][0]['qty'] = 2;
        $this->postJson('/api/v1/orders', $input)->assertConflict();
        $this->get('/cashier/history?q='.$code)->assertOk()->assertSee('Rp 30.000');
        $this->assertDatabaseCount('payments', 1);
        $this->assertDatabaseCount('stock_mutations', 2);
    }

    public function test_qris_must_be_confirmed_and_is_reversible_once(): void
    {
        $code = $this->postJson('/api/v1/orders', $this->payload + ['payment_method' => 'qris_manual'])->assertCreated()->assertJsonPath('data.payment_status', 'pending')->json('data.transaction_code');
        $this->putJson('/api/v1/orders/ORD-A/items', $this->payload)->assertConflict();
        $this->assertDatabaseCount('stock_mutations', 0);
        $url = '/api/v1/payments/'.$code;
        $this->postJson($url.'/confirm')->assertOk()->assertJsonPath('data.payment_status', 'paid');
        $this->postJson($url.'/confirm')->assertOk()->assertJsonPath('meta.idempotent_replay', true);
        $this->postJson($url.'/cancel')->assertUnprocessable();
        $this->postJson($url.'/cancel', ['reason' => 'Uji'])->assertOk();
        $this->postJson($url.'/cancel', ['reason' => 'Uji'])->assertConflict();
        $this->postJson($url.'/confirm')->assertConflict();
        $this->assertDatabaseCount('stock_mutations', 4);
        $this->assertDatabaseHas('ingredients', ['code' => 'BHN-01', 'current_stock' => 1000]);
    }

    public function test_two_items_using_last_cup_cannot_overdraw(): void
    {
        Ingredient::where('code', 'BHN-05')->update(['current_stock' => 1]);
        $this->payload['items'][] = ['menu_code' => 'MNU-02', 'qty' => 1];
        $this->postJson('/api/v1/orders', $this->payload + ['payment_method' => 'cash', 'cash_received' => 50000])->assertUnprocessable();
        $this->assertDatabaseCount('payments', 0);
        $this->assertDatabaseCount('stock_mutations', 0);
        $this->assertDatabaseHas('ingredients',['code' => 'BHN-01', 'current_stock' => 1000]);
    }
}
