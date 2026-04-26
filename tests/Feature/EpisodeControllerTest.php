<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Episode;
use App\Models\Show;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;
use Tymon\JWTAuth\Facades\JWTAuth;

class EpisodeControllerTest extends TestCase
{
    use RefreshDatabase;

    private string $userToken;
    private Show $show;

    protected function setUp(): void
    {
        parent::setUp();

        $user = User::create([
            'username' => 'user_test',
            'password' => bcrypt('user123'),
            'role'     => Role::USER->value,
            'enabled'  => true,
        ]);
        $this->userToken = JWTAuth::fromUser($user);

        // show com episódios para os testes
        $this->show = Show::create([
            'id_integration' => 169,
            'name'           => 'Breaking Bad',
            'rating'         => 9.3,
        ]);

        // season 1 — com ratings
        foreach ([8.5, 9.0, 9.2] as $index => $rating) {
            Episode::create([
                'id'             => Str::uuid(),
                'show_id'        => $this->show->id,
                'id_integration' => $index + 1,
                'name'           => "Episode {$index}",
                'season'         => 1,
                'number'         => $index + 1,
                'rating'         => $rating,
            ]);
        }

        // season 2 — com ratings nulos
        foreach ([1, 2] as $index) {
            Episode::create([
                'id'             => Str::uuid(),
                'show_id'        => $this->show->id,
                'id_integration' => $index + 10,
                'name'           => "Episode null {$index}",
                'season'         => 2,
                'number'         => $index,
                'rating'         => null, // ← todos nulos
            ]);
        }
    }

    // ────────────────────────────────────────────
    // GET /api/episodes/average
    // ────────────────────────────────────────────

    public function test_average_requires_authentication(): void
    {
        $response = $this->getJson('/api/episodes/average');

        $response->assertStatus(401);
    }

    public function test_average_returns_all_shows_when_no_show_id(): void
    {
        $response = $this->withHeader('Authorization', 'Bearer ' . $this->userToken)
            ->getJson('/api/episodes/average');

        $response->assertStatus(200)
            ->assertJsonStructure(['items', 'total', 'page', 'size'])
            ->assertJsonPath('total', 1); // 1 show
    }

    public function test_average_filters_by_show_id(): void
    {
        $response = $this->withHeader('Authorization', 'Bearer ' . $this->userToken)
            ->getJson('/api/episodes/average?show_id=' . $this->show->id);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'items' => [
                    '*' => [
                        'show_id',
                        'seasons' => [
                            '*' => ['season', 'average_rating']
                        ]
                    ]
                ],
                'total',
                'page',
                'size',
            ]);
    }

    public function test_average_season_with_all_null_ratings_returns_zero(): void
    {
        $nullShow = Show::create([
            'id_integration' => 200,
            'name'           => 'Null Rating Show',
        ]);

        foreach ([1, 2] as $index) {
            Episode::create([
                'id'             => Str::uuid(),
                'show_id'        => $nullShow->id,
                'id_integration' => $index + 100,
                'name'           => "Episode {$index}",
                'season'         => 1,
                'number'         => $index,
                'rating'         => null,
            ]);
        }

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->userToken)
            ->getJson('/api/episodes/average?show_id=' . $nullShow->id);

        $response->assertStatus(200);

        // show aparece nos items
        $this->assertEquals($nullShow->id, $response->json('items.0.show_id'));

        // seasons vazia — todos ratings null, nenhuma média calculável
        $this->assertEmpty($response->json('items.0.seasons'));
    }

    public function test_average_calculates_correctly_ignoring_nulls(): void
    {
        $response = $this->withHeader('Authorization', 'Bearer ' . $this->userToken)
            ->getJson('/api/episodes/average?show_id=' . $this->show->id);

        $response->assertStatus(200);

        $seasons = collect($response->json('items.0.seasons'));

        // season 1: (8.5 + 9.0 + 9.2) / 3 = 8.9
        $season1 = $seasons->firstWhere('season', 1);
        $this->assertEquals(8.9, round($season1['average_rating'], 1));
    }

    public function test_average_returns_404_when_no_episodes(): void
    {
        // show sem episódios
        $emptyShow = Show::create([
            'id_integration' => 999,
            'name'           => 'Empty Show',
            'rating'         => null,
        ]);

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->userToken)
            ->getJson('/api/episodes/average?show_id=' . $emptyShow->id);

        $response->assertStatus(404)
            ->assertJsonStructure(['message']);
    }
}