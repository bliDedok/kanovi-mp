<?php

namespace Tests\Feature;

use Tests\TestCase;

class LocalEnvironmentTest extends TestCase
{
    public function test_home_page_loads_with_local_bootstrap_assets_and_no_cdn(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('KANOVI POS');
        $response->assertSee('/vendor/bootstrap/bootstrap.min.css');
        $response->assertSee('/vendor/bootstrap/bootstrap.bundle.min.js');
        $response->assertDontSee('cdn.jsdelivr.net');
        $response->assertDontSee('cdnjs.cloudflare.com');
    }

    public function test_health_endpoint_returns_expected_json_structure(): void
    {
        $response = $this->getJson('/health');

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'status',
            'app',
            'data_mode',
            'db_connection',
            'db_connected',
            'timezone',
            'server_time',
        ]);
        $response->assertJsonPath('status', 'ok');
    }

    public function test_local_bootstrap_files_exist_in_public_vendor(): void
    {
        $this->assertFileExists(public_path('vendor/bootstrap/bootstrap.min.css'));
        $this->assertFileExists(public_path('vendor/bootstrap/bootstrap.bundle.min.js'));
    }
}
