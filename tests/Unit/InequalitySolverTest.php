<?php

namespace Tests\Unit;

use App\Services\InequalitySolver;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class InequalitySolverTest extends TestCase
{
    private InequalitySolver $solver;

    protected function setUp(): void
    {
        parent::setUp();
        $this->solver = new InequalitySolver;
    }

    public function test_linear_example_3x_minus_2_gte_4(): void
    {
        $res = $this->solver->solve('linear', 3, -2, '>=', 4);

        $this->assertSame('[2, ∞)', $res['solution']['intervalNotation']);
        $this->assertSame('{x | x ≥ 2, x ∈ ℝ}', $res['solution']['setNotation']);
        $this->assertTrue($res['solution']['criticalPoints'][0]['closed']);
        $this->assertEqualsWithDelta(2.0, $res['solution']['criticalPoints'][0]['value'], 1e-9);
    }

    public function test_linear_negative_coefficient_flips_sign(): void
    {
        // Kasus uji wajib: -2x + 4 > 0 => (-∞, 2)
        $res = $this->solver->solve('linear', -2, 4, '>', 0);

        $this->assertSame('(-∞, 2)', $res['solution']['intervalNotation']);
        $this->assertSame('sign_flipped', $res['solution']['specialCase']);
        $this->assertFalse($res['solution']['criticalPoints'][0]['closed']);
        $this->assertEqualsWithDelta(2.0, $res['solution']['criticalPoints'][0]['value'], 1e-9);
    }

    public function test_absolute_intersection_example(): void
    {
        // |x - 2| < 3 => (-1, 5)
        $res = $this->solver->solve('absolute', 1, -2, '<', 3);

        $this->assertSame('(-1, 5)', $res['solution']['intervalNotation']);
        $this->assertSame('{x | -1 < x < 5, x ∈ ℝ}', $res['solution']['setNotation']);
        $this->assertSame('intersection', $res['solution']['combinationType']);
        $this->assertCount(2, $res['solution']['criticalPoints']);
        $this->assertFalse($res['solution']['criticalPoints'][0]['closed']);
        $this->assertFalse($res['solution']['criticalPoints'][1]['closed']);
        $this->assertNotNull($res['cases']);
        $this->assertSame('intersection', $res['cases']['combination']);
    }

    public function test_absolute_union_example(): void
    {
        // |2x + 1| >= 5 => (-∞, -3] ∪ [2, ∞)
        $res = $this->solver->solve('absolute', 2, 1, '>=', 5);

        $this->assertSame('(-∞, -3] ∪ [2, ∞)', $res['solution']['intervalNotation']);
        $this->assertSame('union', $res['solution']['combinationType']);
        $this->assertTrue($res['solution']['criticalPoints'][0]['closed']);
        $this->assertTrue($res['solution']['criticalPoints'][1]['closed']);
        $this->assertSame('union', $res['cases']['combination']);
    }

    public function test_absolute_empty_set_negative_c(): void
    {
        // Kasus uji wajib: |x + 1| < -2 => ∅
        $res = $this->solver->solve('absolute', 1, 1, '<', -2);

        $this->assertSame('∅', $res['solution']['intervalNotation']);
        $this->assertSame('empty', $res['solution']['status']);
        $this->assertSame('empty', $res['solution']['specialCase']);
        $this->assertEmpty($res['solution']['intervals']);
    }

    public function test_absolute_all_real_negative_c(): void
    {
        // Kasus uji wajib: |x + 1| >= -2 => (-∞, ∞) / ℝ
        $res = $this->solver->solve('absolute', 1, 1, '>=', -2);

        $this->assertSame('(-∞, ∞)', $res['solution']['intervalNotation']);
        $this->assertSame('all_real', $res['solution']['status']);
        $this->assertSame('all_real', $res['solution']['specialCase']);
    }

    public function test_absolute_negative_coefficient_inside(): void
    {
        // |-2x + 4| < 6 => (-1, 5)
        $res = $this->solver->solve('absolute', -2, 4, '<', 6);

        $this->assertSame('(-1, 5)', $res['solution']['intervalNotation']);
        $this->assertSame('intersection', $res['solution']['combinationType']);
    }

    public function test_absolute_c_equals_zero_edge_cases(): void
    {
        // |2x - 4| <= 0 => {2}
        $point = $this->solver->solve('absolute', 2, -4, '<=', 0);
        $this->assertSame('{2}', $point['solution']['intervalNotation']);
        $this->assertSame('point', $point['solution']['status']);

        // |2x - 4| > 0 => (-∞, 2) ∪ (2, ∞)
        $punctured = $this->solver->solve('absolute', 2, -4, '>', 0);
        $this->assertSame('(-∞, 2) ∪ (2, ∞)', $punctured['solution']['intervalNotation']);
        $this->assertSame('punctured_real', $punctured['solution']['specialCase']);

        // |2x - 4| < 0 => ∅
        $empty = $this->solver->solve('absolute', 2, -4, '<', 0);
        $this->assertSame('∅', $empty['solution']['intervalNotation']);

        // |2x - 4| >= 0 => (-∞, ∞)
        $allReal = $this->solver->solve('absolute', 2, -4, '>=', 0);
        $this->assertSame('(-∞, ∞)', $allReal['solution']['intervalNotation']);
    }

    public function test_linear_zero_coefficient(): void
    {
        // 0x + 5 >= 2 => (-∞, ∞)
        $trueRes = $this->solver->solve('linear', 0, 5, '>=', 2);
        $this->assertSame('all_real', $trueRes['solution']['status']);

        // 0x + 1 >= 5 => ∅
        $falseRes = $this->solver->solve('linear', 0, 1, '>=', 5);
        $this->assertSame('empty', $falseRes['solution']['status']);
    }

    public function test_exact_fraction_output(): void
    {
        // 2x + 1 >= 4 => [3/2, ∞)
        $res = $this->solver->solve('linear', 2, 1, '>=', 4);
        $this->assertSame('[3/2, ∞)', $res['solution']['intervalNotation']);
    }

    public function test_expression_parser(): void
    {
        $parsed = $this->solver->parseExpression('|2x + 1| >= 5');
        $this->assertSame([
            'type' => 'absolute',
            'a' => 2.0,
            'b' => 1.0,
            'operator' => '>=',
            'c' => 5.0,
        ], $parsed);

        $parsed2 = $this->solver->parseExpression('5 - 2x < 11');
        $this->assertSame([
            'type' => 'linear',
            'a' => -2.0,
            'b' => 5.0,
            'operator' => '<',
            'c' => 11.0,
        ], $parsed2);
    }

    public function test_invalid_expression_throws(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->solver->parseExpression('2x + 1 = 5');
    }

    public function test_nested_absolute_value_inequality(): void
    {
        // ||x| + 2x| <= 1 => [-1, 1/3]
        $res = $this->solver->solveExpression('||x| + 2x| <= 1');

        $this->assertSame('general', $res['input']['mode']);
        $this->assertSame('[-1, 1/3]', $res['solution']['intervalNotation']);
        $this->assertTrue($res['solution']['criticalPoints'][0]['closed']);
        $this->assertTrue($res['solution']['criticalPoints'][1]['closed']);
        $this->assertNotNull($res['cases']);
        $this->assertSame('intersection', $res['cases']['combination']);
        $this->assertSame('HP₁ = (-∞, 1/3]', $res['cases']['positive']['result']);
        $this->assertSame('HP₂ = [-1, ∞)', $res['cases']['negative']['result']);
    }

    public function test_quadratic_absolute_value_inequality(): void
    {
        // |x^2 - 5| <= 4 => [-3, -1] ∪ [1, 3]
        $res = $this->solver->solveExpression('|x^2 - 5| <= 4');
        $this->assertSame('[-3, -1] ∪ [1, 3]', $res['solution']['intervalNotation']);
        $this->assertNotNull($res['cases']);
        $this->assertSame('intersection', $res['cases']['combination']);

        // Unicode superscript x² - 4 < 0 => (-2, 2)
        $quad = $this->solver->solveExpression('x² - 4 < 0');
        $this->assertSame('(-2, 2)', $quad['solution']['intervalNotation']);
        $this->assertNull($quad['cases']);
    }

    public function test_rational_fraction_inequality_excludes_denominator_zero(): void
    {
        // (x + 1)/(x - 2) >= 0 => (-∞, -1] ∪ (2, ∞)
        $res = $this->solver->solveExpression('(x + 1)/(x - 2) >= 0');

        $this->assertSame('(-∞, -1] ∪ (2, ∞)', $res['solution']['intervalNotation']);
        $this->assertTrue($res['solution']['criticalPoints'][0]['closed']);
        $this->assertFalse($res['solution']['criticalPoints'][1]['closed']);
    }

    public function test_multiple_absolute_and_sqrt_inequalities(): void
    {
        // |x - 1| + |x + 2| < 5 => (-3, 2)
        $multi = $this->solver->solveExpression('|x - 1| + |x + 2| < 5');
        $this->assertSame('(-3, 2)', $multi['solution']['intervalNotation']);
        $this->assertNotNull($multi['cases']);
        $this->assertSame('piecewise', $multi['cases']['combination']);

        // sqrt(x + 2) >= 2 => [2, ∞)
        $sq = $this->solver->solveExpression('√(x + 2) >= 2');
        $this->assertSame('[2, ∞)', $sq['solution']['intervalNotation']);

        // Tangent zero (x - 2)^2 <= 0 => {2}
        $tangent = $this->solver->solveExpression('(x - 2)^2 <= 0');
        $this->assertSame('{2}', $tangent['solution']['intervalNotation']);
    }
}
