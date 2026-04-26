<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Show;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Tymon\JWTAuth\Facades\JWTAuth;

class ShowControllerTest extends TestCase
{

    use RefreshDatabase;

    private string $adminToken;
    private string $userToken;

    protected function setUp(): void
    {
        parent::setUp();

        $admin = User::create([
            'username' => 'admin_test',
            'password' => bcrypt('admin123'),
            'role'     => Role::ADMIN->value,
            'enabled'  => true,
        ]);
        $this->adminToken = JWTAuth::fromUser($admin);

        $user = User::create([
            'username' => 'user_test',
            'password' => bcrypt('user123'),
            'role'     => Role::USER->value,
            'enabled'  => true,
        ]);
        $this->userToken = JWTAuth::fromUser($user);
    }

    public function test_store_requires_authentication(): void
    {
        $response = $this->postJson('/api/shows', ['name' => 'Breaking Bad']);

        $response->assertStatus(401);
    }

    public function test_store_requires_admin_role(): void
    {
        $response = $this->withHeader('Authorization', 'Bearer ' . $this->userToken)
            ->postJson('/api/shows', ['name' => 'Breaking Bad']);

        $response->assertStatus(403);
    }

    public function test_store_validates_name_required(): void
    {
        $response = $this->withHeader('Authorization', 'Bearer ' . $this->adminToken)
            ->postJson('/api/shows', []);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['name']);
    }

    public function test_store_syncs_show_from_tvmaze(): void
    {
        $response = $this->withHeader('Authorization', 'Bearer ' . $this->adminToken)
            ->postJson('/api/shows', ['name' => 'Breaking Bad']);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'id',
                'name',
                'rating',
                'status',
                'created_at',
            ])
            ->assertJsonPath('name', 'Breaking Bad');

        $this->assertDatabaseHas('shows', ['name' => 'Breaking Bad']);
    }

    public function test_store_returns_404_when_show_not_found_on_tvmaze(): void
    {
        $response = $this->withHeader('Authorization', 'Bearer ' . $this->adminToken)
            ->postJson('/api/shows', ['name' => 'XYZ_SHOW_INEXISTENTE_123456']);

        $response->assertStatus(404)
            ->assertJsonStructure(['message']);
    }

    public function test_store_returns_409_when_show_already_synced(): void
    {
        // sincroniza pela primeira vez
        $this->withHeader('Authorization', 'Bearer ' . $this->adminToken)
            ->postJson('/api/shows', ['name' => 'Breaking Bad']);

        // tenta sincronizar novamente
        $response = $this->withHeader('Authorization', 'Bearer ' . $this->adminToken)
            ->postJson('/api/shows', ['name' => 'Breaking Bad']);

        $response->assertStatus(409)
            ->assertJsonStructure(['message']);
    }

    public function test_index_requires_authentication(): void
    {
        $response = $this->getJson('/api/shows');

        $response->assertStatus(401);
    }

    public function test_index_returns_paginated_shows(): void
    {
        Show::create([
            'id_integration' => 169,
            'name'           => 'Breaking Bad',
            'rating'         => 9.3,
        ]);

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->userToken)
            ->getJson('/api/shows');

        $response->assertStatus(200)
            ->assertJsonStructure(['items', 'total', 'page', 'size'])
            ->assertJsonPath('total', 1);
    }

    public function test_index_filters_by_name(): void
    {
        Show::create(['id_integration' => 169, 'name' => 'Breaking Bad', 'rating' => 9.3]);
        Show::create(['id_integration' => 82, 'name' => 'Game of Thrones', 'rating' => 9.2]);

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->userToken)
            ->getJson('/api/shows?name=Breaking');

        $response->assertStatus(200)
            ->assertJsonPath('total', 1)
            ->assertJsonPath('items.0.name', 'Breaking Bad');
    }

    public function test_index_returns_empty_with_message_when_no_results(): void
    {
        $response = $this->withHeader('Authorization', 'Bearer ' . $this->userToken)
            ->getJson('/api/shows?name=XYZ_INEXISTENTE');

        $response->assertStatus(200)
            ->assertJsonPath('total', 0)
            ->assertJsonPath('items', []);
    }

}