<?php

namespace Tests\Feature\Cashier;

use App\Models\Ingredient;
use App\Models\Menu;
use App\Models\User;
use Database\Seeders\KanoviMasterSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MenuCatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_cashier_can_view_operational_catalog_with_prices_and_categories(): void
    {
        $this->seed(KanoviMasterSeeder::class);
        $kasir = User::where('username', 'kasir_restart')->firstOrFail();

        $response = $this->actingAs($kasir)->get('/cashier');

        $response->assertStatus(200);
        $response->assertSee('Americano Iced');
        $response->assertSee('Rp 20.000');
        $response->assertSee('Kopi Susu Gula Aren');
        $response->assertSee('Rp 25.000');
        $response->assertSee('Butter Croissant');
        $response->assertSee('Tersedia');
    }

    public function test_catalog_distinguishes_unavailable_and_out_of_stock_items_and_disables_addition(): void
    {
        $this->seed(KanoviMasterSeeder::class);
        $kasir = User::where('username', 'kasir_restart')->firstOrFail();

        // 1. Tandai MNU-06 tidak tersedia secara manual
        Menu::where('code', 'MNU-06')->update(['is_available' => false]);

        // 2. Habiskan stok BHN-06 (Butter Croissant) sehingga MNU-05 otomatis habis
        Ingredient::where('code', 'BHN-06')->update(['current_stock' => 0]);

        $web = $this->actingAs($kasir)->get('/cashier');
        $web->assertStatus(200);
        $web->assertSee('Habis');
        $web->assertSee('Menu Habis — Tidak Dapat Ditambahkan');

        $api = $this->actingAs($kasir)->getJson('/api/v1/catalog/menus');
        $api->assertStatus(200)->assertJsonPath('success', true);

        $byCode = collect($api->json('data'))->keyBy('code');
        $this->assertTrue($byCode['MNU-01']['effectively_available']);
        $this->assertFalse($byCode['MNU-05']['effectively_available']);
        $this->assertFalse($byCode['MNU-06']['effectively_available']);
    }

    public function test_catalog_category_filter_and_role_restriction(): void
    {
        $this->seed(KanoviMasterSeeder::class);
        $kasir = User::where('username', 'kasir_restart')->firstOrFail();
        $barista = User::where('username', 'barista_pusat')->firstOrFail();

        $filtered = $this->actingAs($kasir)->getJson('/api/v1/catalog/menus?category=Makanan');
        $filtered->assertStatus(200)->assertJsonCount(1, 'data');
        $this->assertSame('MNU-05', $filtered->json('data.0.code'));

        $this->actingAs($barista)->getJson('/api/v1/catalog/menus')->assertStatus(403);
    }
}
