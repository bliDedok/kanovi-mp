<?php

namespace Tests\Feature\Cashier;

use App\Models\Menu;
use App\Models\User;
use Database\Seeders\KanoviMasterSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderAndTotalTest extends TestCase
{
    use RefreshDatabase;

    public function test_order_creation_calculates_subtotals_and_total_accurately(): void
    {
        $this->seed(KanoviMasterSeeder::class);
        $kasir = User::where('username', 'kasir_restart')->firstOrFail();

        // Data acuan TRX-T05 (ORD-05): 1x Kopi Susu Gula Aren (25.000) + 2x Butter Croissant (22.000) = 69.000
        $response = $this->actingAs($kasir)->postJson('/api/v1/orders', [
            'client_order_id' => 'ORD-05',
            'location_code' => 'LOC-RESTART',
            'items' => [
                ['menu_code' => 'MNU-02', 'qty' => 1],
                ['menu_code' => 'MNU-05', 'qty' => 2],
            ],
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.order_code', 'ORD-05')
            ->assertJsonPath('data.location_code', 'LOC-RESTART')
            ->assertJsonPath('data.order_status', 'pending_payment')
            ->assertJsonPath('data.total_amount', 69000)
            ->assertJsonPath('meta.idempotent_replay', false);

        $this->assertDatabaseHas('orders', [
            'client_order_id' => 'ORD-05',
            'total_amount' => 69000,
        ]);
        $this->assertDatabaseCount('order_items', 2);
    }

    public function test_updating_item_quantities_and_removing_item_recalculates_total(): void
    {
        $this->seed(KanoviMasterSeeder::class);
        $kasir = User::where('username', 'kasir_restart')->firstOrFail();

        $this->actingAs($kasir)->postJson('/api/v1/orders', [
            'client_order_id' => 'ORD-05',
            'items' => [
                ['menu_code' => 'MNU-02', 'qty' => 1],
                ['menu_code' => 'MNU-05', 'qty' => 2],
            ],
        ])->assertStatus(201);

        // Ubah jumlah Butter Croissant dari 2 menjadi 1 -> total 25.000 + 22.000 = 47.000
        $update1 = $this->actingAs($kasir)->putJson('/api/v1/orders/ORD-05/items', [
            'items' => [
                ['menu_code' => 'MNU-02', 'qty' => 1],
                ['menu_code' => 'MNU-05', 'qty' => 1],
            ],
        ]);
        $update1->assertStatus(200)->assertJsonPath('data.total_amount', 47000);

        // Hapus Butter Croissant -> tersisa 1x MNU-02 = 25.000
        $update2 = $this->actingAs($kasir)->putJson('/api/v1/orders/ORD-05/items', [
            'items' => [
                ['menu_code' => 'MNU-02', 'qty' => 1],
            ],
        ]);
        $update2->assertStatus(200)->assertJsonPath('data.total_amount', 25000);
        $this->assertDatabaseCount('order_items', 1);
    }

    public function test_empty_order_invalid_qty_and_unavailable_menu_are_rejected(): void
    {
        $this->seed(KanoviMasterSeeder::class);
        $kasir = User::where('username', 'kasir_restart')->firstOrFail();

        // Pesanan kosong
        $this->actingAs($kasir)->postJson('/api/v1/orders', [
            'client_order_id' => 'ORD-EMPTY',
            'items' => [],
        ])->assertStatus(422);

        // Jumlah tidak valid (0)
        $this->actingAs($kasir)->postJson('/api/v1/orders', [
            'client_order_id' => 'ORD-BADQTY',
            'items' => [['menu_code' => 'MNU-01', 'qty' => 0]],
        ])->assertStatus(422);

        // Menu habis
        Menu::where('code', 'MNU-06')->update(['is_available' => false]);
        $this->actingAs($kasir)->postJson('/api/v1/orders', [
            'client_order_id' => 'ORD-UNAVAIL',
            'items' => [['menu_code' => 'MNU-06', 'qty' => 1]],
        ])->assertStatus(422);
    }

    public function test_resending_order_with_same_client_order_id_is_idempotent(): void
    {
        $this->seed(KanoviMasterSeeder::class);
        $kasir = User::where('username', 'kasir_restart')->firstOrFail();

        $payload = [
            'client_order_id' => 'ORD-03',
            'items' => [
                ['menu_code' => 'MNU-03', 'qty' => 1],
                ['menu_code' => 'MNU-05', 'qty' => 1],
            ],
        ];

        $this->actingAs($kasir)->postJson('/api/v1/orders', $payload)
            ->assertStatus(201)
            ->assertJsonPath('data.total_amount', 50000)
            ->assertJsonPath('meta.idempotent_replay', false);

        $this->actingAs($kasir)->postJson('/api/v1/orders', $payload)
            ->assertStatus(200)
            ->assertJsonPath('data.total_amount', 50000)
            ->assertJsonPath('meta.idempotent_replay', true);

        $this->assertDatabaseCount('orders', 1);
    }
}
