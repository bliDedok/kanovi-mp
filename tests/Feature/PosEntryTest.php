<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\KanoviMasterSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PosEntryTest extends TestCase
{
    use RefreshDatabase;

    public function test_start_screen_and_workspaces_are_usable_with_local_assets(): void
    {
        $this->seed(KanoviMasterSeeder::class);
        $this->get('/')->assertOk()->assertSee('Masuk ke akun')->assertSee('name="password"', false)->assertDontSee('kanovi123')->assertDontSee('DB_DATABASE');
        foreach (['kasir' => '/cashier', 'barista' => '/barista', 'pemilik' => '/owner'] as $role => $path) {
            $this->actingAs(User::where('role', $role)->firstOrFail());
            $this->get('/')->assertOk()->assertSee('Lanjutkan sebagai '.$role);
            $this->get('/login')->assertRedirect($path);
            $this->get($path)->assertOk()->assertSee('css/kanovi.css')->assertDontSee('cdn.jsdelivr.net');
        }
        foreach (['css/kanovi.css', 'js/cashier.js', 'js/sync.js', 'vendor/bootstrap/bootstrap.min.css', 'vendor/bootstrap/bootstrap.bundle.min.js'] as $asset) {
            $this->assertFileExists(public_path($asset));
        }
    }

    public function test_filter_does_not_remove_other_categories_from_tablet(): void
    {
        $this->seed(KanoviMasterSeeder::class);
        $this->actingAs(User::where('role', 'kasir')->firstOrFail());
        $this->get('/cashier?category=Makanan')->assertOk()->assertSee('Americano Iced')->assertSee('Butter Croissant');
        $this->getJson('/api/v1/catalog/menus?category[]=Kopi')->assertUnprocessable();
    }
}
