<?php

namespace Tests\Feature\Inventory;

use App\Models\Ingredient;
use App\Models\User;
use Database\Seeders\KanoviMasterSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AlertTest extends TestCase
{
    use RefreshDatabase;

    public function test_cup_alert_on_threshold_below_and_recovery(): void
    {
        $this->seed(KanoviMasterSeeder::class);
        $this->actingAs(User::where('role', 'pemilik')->firstOrFail());
        $cup = Ingredient::where('code', 'BHN-05')->firstOrFail();
        foreach ([[26, null], [25, 'at_threshold'], [24, 'below_threshold'], [26, null]] as [$balance,$condition]) {
            $cup->update(['current_stock' => $balance]);
            $response = $this->getJson('/api/v1/owner/inventory/alerts')->assertOk();
            $row = collect($response->json('data'))->firstWhere('ingredient_code', 'BHN-05');
            $this->assertSame($condition, $row['condition'] ?? null);
            $this->get('/owner')->assertViewHas('stock', fn ($rows) => $rows->firstWhere('ingredient_code', 'BHN-05')['alert_active'] === ($condition !== null));
        }
    }
}
