<?php

namespace Tests\Feature;

use App\Models\InequalityHistory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InequalityApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_homepage_loads_without_nim_or_rl118_and_shows_login_for_guest(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('Masuk', false);
        $response->assertSee('Daftar', false);
        $response->assertDontSee('2604750', false);
        $response->assertDontSee('RL118', false);
        $response->assertDontSee('NIM', false);

        $this->getJson('/api/histories')->assertStatus(401);
    }

    public function test_api_solve_returns_valid_json_and_point_check(): void
    {
        $response = $this->postJson('/api/solve', [
            'type' => 'absolute',
            'a' => 1,
            'b' => -2,
            'operator' => '<',
            'c' => 3,
            'testX' => 0,
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('ok', true)
            ->assertJsonPath('data.solution.intervalNotation', '(-1, 5)')
            ->assertJsonPath('data.pointCheck.satisfied', true);
    }

    public function test_api_parse_expression(): void
    {
        $response = $this->postJson('/api/parse', [
            'expression' => '-2x + 4 > 0',
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('ok', true)
            ->assertJsonPath('data.solution.intervalNotation', '(-∞, 2)');
    }

    public function test_verified_user_can_manage_personal_histories_including_nested_expressions(): void
    {
        $user = User::factory()->create(['name' => 'Galang Jihad']);
        $otherUser = User::factory()->create(['name' => 'Pengguna Lain']);

        $unverified = User::factory()->unverified()->create();
        $this->actingAs($unverified)
            ->postJson('/api/histories', [
                'type' => 'linear',
                'a' => 1,
                'b' => 0,
                'operator' => '>',
                'c' => 0,
            ])
            ->assertStatus(403);

        $this->actingAs($user);

        $create = $this->postJson('/api/histories', [
            'mode' => 'general',
            'expression' => '||x| + 2x| <= 1',
        ]);

        $create->assertStatus(201)
            ->assertJsonPath('ok', true)
            ->assertJsonPath('history.intervalNotation', '[-1, 1/3]')
            ->assertJsonCount(1, 'histories');

        $historyId = $create->json('history.id');
        $this->assertDatabaseHas('inequality_histories', [
            'id' => $historyId,
            'user_id' => $user->id,
            'interval_notation' => '[-1, 1/3]',
        ]);

        // Another user cannot delete this user's history
        $this->actingAs($otherUser)
            ->deleteJson("/api/histories/{$historyId}")
            ->assertStatus(403);

        // Owner deletes it cleanly
        $this->actingAs($user)
            ->deleteJson("/api/histories/{$historyId}")
            ->assertStatus(200)
            ->assertJsonCount(0, 'histories');

        $this->assertDatabaseCount('inequality_histories', 0);

        $this->actingAs($user)
            ->postJson('/api/histories', [
                'type' => 'absolute',
                'a' => 2,
                'b' => 1,
                'operator' => '>=',
                'c' => 5,
            ])->assertStatus(201);

        $this->actingAs($user)
            ->deleteJson('/api/histories')
            ->assertStatus(200)
            ->assertJsonCount(0, 'histories');

        $this->assertSame(0, InequalityHistory::count());
    }
}
