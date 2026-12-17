<?php

namespace Tests\Feature\Auth;

use App\Models\AuditLog;
use App\Models\User;
use Database\Seeders\KanoviMasterSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PosPermissionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_denied_actions_leave_business_data_unchanged_and_record_the_actor(): void
    {
        $this->seed(KanoviMasterSeeder::class);
        $users = User::get()->keyBy('role');
        $this->getJson('/api/v1/queue')->assertUnauthorized();
        $this->actingAs($users['kasir']);
        $payload = ['client_order_id' => 'ORD-TEST', 'items' => [['menu_code' => 'MNU-01', 'qty' => 1]], 'payment_method' => 'qris_manual'];
        $code = $this->postJson('/api/v1/orders', $payload)->assertCreated()->json('data.transaction_code');
        $confirm = "/api/v1/payments/$code/confirm";
        $threshold = '/api/v1/owner/inventory/BHN-05/threshold';
        $progress = '/api/v1/queue/ORD-TEST/status';
        foreach (['barista', 'pemilik'] as $role) {
            $this->actingAs($users[$role])->postJson($confirm)->assertForbidden();
            $this->postJson('/api/v1/orders', $payload)->assertForbidden();
            $this->assertDatabaseHas('payments', ['transaction_code' => $code, 'payment_status' => 'pending']);
        }
        $this->assertDatabaseCount('stock_mutations', 0);
        $this->actingAs($users['kasir'])->postJson($confirm)->assertOk();
        foreach ($users as $role => $user) {
            $this->actingAs($user)->getJson('/api/v1/queue')->assertOk()->assertJsonPath('data.0.order_code', 'ORD-TEST');
            if ($role !== 'barista') {
                $this->patchJson($progress, ['order_status' => 'in_progress'])->assertForbidden();
            }
            if ($role !== 'pemilik') {
                $this->patchJson($threshold, ['min_threshold' => 50])->assertForbidden();
                $this->getJson('/owner/audit-logs')->assertForbidden();
                $this->getJson('/api/v1/owner/reports/summary')->assertForbidden();
            }
            if ($role !== 'kasir') {
                $this->postJson("/api/v1/payments/$code/cancel", ['reason' => 'Uji'])->assertForbidden();
            }
            $this->assertNotNull(AuditLog::where('actor_id', $user->id)->where('action', 'auth.denied')->firstOrFail()->created_at);
        }
        $this->assertDatabaseHas('ingredients', ['code' => 'BHN-05', 'current_stock' => 49, 'min_threshold' => 25]);
        $this->assertDatabaseHas('orders', ['client_order_id' => 'ORD-TEST', 'order_status' => 'received']);
        $this->assertDatabaseHas('payments', ['transaction_code' => $code, 'payment_status' => 'paid']);
        $this->assertDatabaseCount('stock_mutations', 2);
        $this->actingAs($users['barista'])->patchJson($progress, ['order_status' => 'in_progress'])->assertOk();
        $this->actingAs($users['pemilik'])->patchJson($threshold, ['min_threshold' => -1])->assertUnprocessable();
        $this->patchJson($threshold, ['min_threshold' => 49])->assertOk();
        $this->getJson('/api/v1/owner/inventory/alerts')->assertJsonFragment(['condition' => 'at_threshold', 'ingredient_code' => 'BHN-05']);
        $this->getJson('/owner/audit-logs')->assertOk();
        foreach (['kasir' => 'payment.confirm', 'barista' => 'queue.update', 'pemilik' => 'inventory.threshold'] as $role => $action) {
            $this->assertNotNull(AuditLog::where('action', $action)->where('actor_id', $users[$role]->id)->firstOrFail()->created_at);
        }
    }
}
