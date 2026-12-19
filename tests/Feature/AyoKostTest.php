<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AyoKostTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    public function test_admin_pages_return_200(): void
    {
        foreach (['/admin', '/admin/kosts', '/admin/bookings', '/admin/transactions', '/admin/shipping', '/admin/users'] as $uri) {
            $this->get($uri)->assertStatus(200);
        }
    }

    public function test_rest_api_endpoints_return_json_200(): void
    {
        $this->getJson('/api/dashboard')->assertStatus(200)->assertJsonPath('status', true);
        $this->getJson('/api/kosts')->assertStatus(200)->assertJsonPath('status', true);
        $this->getJson('/api/bookings')->assertStatus(200)->assertJsonPath('status', true);
        $this->getJson('/api/transactions')->assertStatus(200)->assertJsonPath('status', true);
        $this->getJson('/api/shipping/cities')->assertStatus(200)->assertJsonPath('status', true);

        $this->postJson('/api/shipping/cost', [
            'origin' => '350',
            'destination' => '152',
            'weight' => 1000,
            'courier' => 'jne',
        ])->assertStatus(200)->assertJsonPath('status', true);

        $this->postJson('/api/auth/login', [
            'email' => 'hakim@ayokost.com',
            'password' => 'password123',
        ])->assertStatus(200)->assertJsonPath('status', true);
    }
}
