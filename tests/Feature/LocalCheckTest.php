<?php

namespace Tests\Feature;

use App\Models\Ingredient;
use Database\Seeders\KanoviMasterSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LocalCheckTest extends TestCase
{
    use RefreshDatabase;

    public function test_check_detects_empty_data_and_preserves_existing_stock(): void
    {
        $this->artisan('kanovi:cek')->assertFailed();
        $this->seed(KanoviMasterSeeder::class);
        Ingredient::where('code', 'BHN-01')->update(['current_stock' => 123]);
        $this->artisan('kanovi:cek')->expectsOutputToContain('6 menu')->assertSuccessful();
        $this->assertDatabaseHas('ingredients', ['code' => 'BHN-01', 'current_stock' => 123]);
        $this->assertDatabaseCount('payments', 0);
    }
}
