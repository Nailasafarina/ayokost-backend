<?php

namespace Tests\Feature;

use App\Models\Kost;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class KostLikeTest extends TestCase
{
    use RefreshDatabase;

    private function createUser(string $email = 'klien@ayokost.com', string $role = 'klien'): User
    {
        return User::create([
            'name' => 'Test User',
            'email' => $email,
            'password' => Hash::make('password123'),
            'role' => $role,
        ]);
    }

    private function createKost(User $owner, string $name): Kost
    {
        return Kost::create([
            'user_id' => $owner->id,
            'name' => $name,
            'address' => 'Jl. Merdeka No. 1',
            'city' => 'Lhokseumawe',
            'type' => 'Campur',
            'category' => 'Campur',
            'price_per_month' => 700000,
            'total_rooms' => 10,
            'available_rooms' => 5,
            'status' => 'active',
        ]);
    }

    public function test_toggle_like_requires_authentication(): void
    {
        $owner = $this->createUser('owner@ayokost.com', 'pemilik');
        $kost = $this->createKost($owner, 'Kost Meranti');

        $this->postJson("/api/kosts/{$kost->id}/like")->assertStatus(401);
        $this->getJson('/api/favorites')->assertStatus(401);
    }

    public function test_user_can_toggle_like_and_see_is_liked_across_endpoints(): void
    {
        $owner = $this->createUser('owner@ayokost.com', 'pemilik');
        $client = $this->createUser('client@ayokost.com', 'klien');
        $kost1 = $this->createKost($owner, 'Kost Meranti');
        $kost2 = $this->createKost($owner, 'Kost Mahogani');

        $token = $client->createToken('test-token')->plainTextToken;
        $headers = ['Authorization' => "Bearer {$token}"];

        // 1. Toggle like ON
        $this->withHeaders($headers)
            ->postJson("/api/kosts/{$kost1->id}/like")
            ->assertStatus(200)
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.kost_id', $kost1->id)
            ->assertJsonPath('data.is_liked', true)
            ->assertJsonPath('data.is_favorite', true)
            ->assertJsonPath('data.likes_count', 1);

        $this->assertDatabaseHas('kost_likes', [
            'user_id' => $client->id,
            'kost_id' => $kost1->id,
        ]);

        // 2. GET /api/kosts returns all kosts with accurate is_liked
        $listRes = $this->withHeaders($headers)
            ->getJson('/api/kosts')
            ->assertStatus(200)
            ->assertJsonPath('status', true);

        $items = collect($listRes->json('data'))->keyBy('id');
        $this->assertTrue($items->has($kost1->id));
        $this->assertTrue($items->has($kost2->id));
        $this->assertTrue($items[$kost1->id]['is_liked']);
        $this->assertFalse($items[$kost2->id]['is_liked']);

        // 3. GET /api/kosts/{kost} returns accurate is_liked
        $this->withHeaders($headers)
            ->getJson("/api/kosts/{$kost1->id}")
            ->assertStatus(200)
            ->assertJsonPath('data.is_liked', true);

        $this->withHeaders($headers)
            ->getJson("/api/kosts/{$kost2->id}")
            ->assertStatus(200)
            ->assertJsonPath('data.is_liked', false);

        // 4. GET /api/favorites returns only liked kosts
        $this->withHeaders($headers)
            ->getJson('/api/favorites')
            ->assertStatus(200)
            ->assertJsonPath('status', true)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $kost1->id)
            ->assertJsonPath('data.0.is_liked', true)
            ->assertJsonPath('liked_kost_ids.0', $kost1->id);

        // 5. Toggle like OFF
        $this->withHeaders($headers)
            ->postJson("/api/kosts/{$kost1->id}/like")
            ->assertStatus(200)
            ->assertJsonPath('data.is_liked', false)
            ->assertJsonPath('data.likes_count', 0);

        $this->assertDatabaseMissing('kost_likes', [
            'user_id' => $client->id,
            'kost_id' => $kost1->id,
        ]);

        $this->withHeaders($headers)
            ->getJson('/api/favorites')
            ->assertStatus(200)
            ->assertJsonCount(0, 'data');
    }
}
