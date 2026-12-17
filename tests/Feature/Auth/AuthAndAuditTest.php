<?php

namespace Tests\Feature\Auth;

use App\Models\AuditLog;
use App\Models\User;
use App\Services\AuditLogger;
use Database\Seeders\KanoviMasterSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthAndAuditTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_and_logout_flow_works_for_all_three_roles_and_writes_audit_logs(): void
    {
        $this->seed(KanoviMasterSeeder::class);

        $cases = [
            ['kasir_restart', '/cashier'],
            ['barista_pusat', '/barista'],
            ['owner_kanovi', '/owner'],
        ];

        foreach ($cases as [$username, $expectedRedirect]) {
            $response = $this->post('/login', [
                'username' => $username,
                'password' => 'kanovi123',
            ]);

            $response->assertRedirect($expectedRedirect);
            $this->assertAuthenticated();

            $this->assertDatabaseHas('audit_logs', [
                'action' => 'auth.login',
                'entity_id' => $username,
            ]);

            $this->post('/logout')->assertRedirect('/login');
            $this->assertGuest();

            $this->assertDatabaseHas('audit_logs', [
                'action' => 'auth.logout',
                'entity_id' => $username,
            ]);
        }
    }

    public function test_role_based_access_control_enforces_boundaries_and_logs_denied_attempts(): void
    {
        $this->seed(KanoviMasterSeeder::class);

        $kasir = User::where('username', 'kasir_restart')->firstOrFail();
        $barista = User::where('username', 'barista_pusat')->firstOrFail();
        $owner = User::where('username', 'owner_kanovi')->firstOrFail();

        // Guest dialihkan ke login
        $this->get('/cashier')->assertRedirect('/login');

        // Kasir: boleh /cashier, ditolak di /barista dan /owner
        $this->actingAs($kasir)->get('/cashier')->assertStatus(200);
        $this->actingAs($kasir)->get('/barista')->assertStatus(403);
        $this->actingAs($kasir)->get('/owner')->assertStatus(403);

        // Barista: boleh /barista, ditolak di /cashier dan /owner
        $this->actingAs($barista)->get('/barista')->assertStatus(200);
        $this->actingAs($barista)->get('/cashier')->assertStatus(403);
        $this->actingAs($barista)->getJson('/owner/audit-logs')->assertStatus(403);

        // Pemilik: boleh /owner & /owner/audit-logs, ditolak di /cashier & /barista
        $this->actingAs($owner)->get('/owner')->assertStatus(200);
        $this->actingAs($owner)->getJson('/owner/audit-logs')
            ->assertStatus(200)
            ->assertJsonPath('success', true);
        $this->actingAs($owner)->get('/cashier')->assertStatus(403);
        $this->actingAs($owner)->get('/barista')->assertStatus(403);

        $this->assertGreaterThanOrEqual(4, AuditLog::where('action', 'auth.denied')->count());
    }

    public function test_audit_logger_records_transaction_actions_and_strips_sensitive_keys(): void
    {
        $this->seed(KanoviMasterSeeder::class);
        $kasir = User::where('username', 'kasir_restart')->firstOrFail();

        $log = AuditLogger::log($kasir, 'payment.confirm', 'payment', 'TRX-Q01', [
            'order_code' => 'ORD-06',
            'amount' => 25000,
            'password' => 'should-be-stripped',
        ]);

        $this->assertSame($kasir->id, $log->actor_id);
        $this->assertSame('payment.confirm', $log->action);
        $this->assertSame('TRX-Q01', $log->entity_id);
        $this->assertArrayNotHasKey('password', $log->payload_summary);
    }
}
