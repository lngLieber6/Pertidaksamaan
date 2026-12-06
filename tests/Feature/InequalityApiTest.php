<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InequalityApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_homepage_loads_with_clean_empty_history_and_student_identity(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('Galang Jihad Muhammad', false);
        $response->assertSee('2604750', false);
        $response->assertSee('02 // Histori', false);
        $response->assertDontSee('Kasus Uji', false);

        $histories = $this->getJson('/api/histories');
        $histories->assertStatus(200)->assertJsonCount(0, 'histories');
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

    public function test_api_parse_and_history_for_nested_absolute_expression(): void
    {
        $parsed = $this->postJson('/api/parse', [
            'expression' => '||x| + 2x| <= 1',
        ]);

        $parsed->assertStatus(200)
            ->assertJsonPath('ok', true)
            ->assertJsonPath('data.input.mode', 'general')
            ->assertJsonPath('data.solution.intervalNotation', '[-1, 1/3]');

        $checked = $this->postJson('/api/solve', [
            'mode' => 'general',
            'expression' => '||x| + 2x| <= 1',
            'testX' => 0,
        ]);

        $checked->assertStatus(200)
            ->assertJsonPath('data.pointCheck.satisfied', true);

        $saved = $this->postJson('/api/histories', [
            'mode' => 'general',
            'expression' => '||x| + 2x| <= 1',
        ]);

        $saved->assertStatus(201)
            ->assertJsonPath('history.mode', 'general')
            ->assertJsonPath('history.intervalNotation', '[-1, 1/3]');
    }

    public function test_histories_crud_in_database(): void
    {
        $create = $this->postJson('/api/histories', [
            'type' => 'linear',
            'a' => -2,
            'b' => 4,
            'operator' => '>',
            'c' => 0,
        ]);

        $create->assertStatus(201)
            ->assertJsonPath('ok', true)
            ->assertJsonPath('history.intervalNotation', '(-∞, 2)')
            ->assertJsonCount(1, 'histories');

        $historyId = $create->json('history.id');
        $this->assertDatabaseHas('inequality_histories', [
            'id' => $historyId,
            'interval_notation' => '(-∞, 2)',
        ]);

        $this->deleteJson("/api/histories/{$historyId}")
            ->assertStatus(200)
            ->assertJsonCount(0, 'histories');

        $this->assertDatabaseCount('inequality_histories', 0);

        $this->postJson('/api/histories', [
            'type' => 'absolute',
            'a' => 2,
            'b' => 1,
            'operator' => '>=',
            'c' => 5,
        ])->assertStatus(201);

        $this->deleteJson('/api/histories')
            ->assertStatus(200)
            ->assertJsonCount(0, 'histories');
        $this->assertDatabaseCount('inequality_histories', 0);
    }
}
