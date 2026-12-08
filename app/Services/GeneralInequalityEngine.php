<?php

namespace App\Services;

use InvalidArgumentException;

/**
 * General mathematical inequality solver for nested |...|, quadratics, polynomials,
 * rational fractions, square roots, and expressions on both sides of the inequality.
 */
class GeneralInequalityEngine
{
    private const EPS = 1e-10;

    private const SCAN_RANGE = 160.0;

    public function __construct(
        private readonly MathExpressionParser $parser
    ) {}

    public function solve(string $rawExpression, bool $includeCases = true): array
    {
        $normalizedOp = str_replace(['≤', '≥', '−', '–'], ['<=', '>=', '-', '-'], trim($rawExpression));
        if (! preg_match('/^(.+?)(<=|>=|<|>)(.+)$/', $normalizedOp, $m)) {
            throw new InvalidArgumentException('Ekspresi harus memuat tanda pertidaksamaan (<, <=, >, atau >=).');
        }

        $lhsRaw = trim($m[1]);
        $operator = $m[2];
        $rhsRaw = trim($m[3]);

        $lhsAst = $this->parser->parse($lhsRaw);
        $rhsAst = $this->parser->parse($rhsRaw);

        $diffAst = [
            'kind' => 'binop',
            'op' => '-',
            'left' => $lhsAst,
            'right' => $rhsAst,
        ];

        $evalLhs = fn (float $x): array => $this->parser->evaluate($lhsAst, $x);
        $evalRhs = fn (float $x): array => $this->parser->evaluate($rhsAst, $x);
        $evalDiff = fn (float $x): array => $this->parser->evaluate($diffAst, $x);

        // Collect inner abs / sqrt kinks and denominator singularities
        $absArgs = [];
        $sqrtArgs = [];
        $denominators = [];
        $this->parser->collectFeatures($lhsAst, $absArgs, $sqrtArgs, $denominators);
        $this->parser->collectFeatures($rhsAst, $absArgs, $sqrtArgs, $denominators);

        $kinks = [];
        foreach ($absArgs as $arg) {
            $kinks = array_merge($kinks, $this->findRoots($arg));
        }
        foreach ($sqrtArgs as $arg) {
            $kinks = array_merge($kinks, $this->findRoots($arg));
        }

        $singularities = [];
        foreach ($denominators as $den) {
            $singularities = array_merge($singularities, $this->findRoots($den));
        }

        $equationRoots = $this->findRoots($diffAst);

        // Combine & deduplicate all candidate breakpoints
        $allCandidates = $this->deduplicateSorted(array_merge($kinks, $singularities, $equationRoots));

        // Snap candidates to exact integers / simple fractions when possible
        $snappedPoints = [];
        foreach ($allCandidates as $pt) {
            $snapped = $this->snapExact($pt);
            $snappedPoints[] = $snapped;
        }
        $snappedPoints = $this->deduplicateSnapped($snappedPoints);

        $satisfiesAt = function (float $x) use ($evalLhs, $evalRhs, $operator): bool {
            $l = $evalLhs($x);
            $r = $evalRhs($x);
            if (! $l['defined'] || ! $r['defined']) {
                return false;
            }

            return $this->compare($l['value'], $operator, $r['value']);
        };

        // Test open intervals and boundary points
        $openSegments = [];
        if (empty($snappedPoints)) {
            $openSegments[] = [
                'left' => null,
                'right' => null,
                'satisfied' => $satisfiesAt(0.0),
            ];
        } else {
            $first = $snappedPoints[0];
            $openSegments[] = [
                'left' => null,
                'right' => $first,
                'satisfied' => $satisfiesAt($first['value'] - 1.5),
            ];

            for ($i = 0; $i < count($snappedPoints) - 1; $i++) {
                $a = $snappedPoints[$i];
                $b = $snappedPoints[$i + 1];
                $mid = ($a['value'] + $b['value']) / 2.0;
                $openSegments[] = [
                    'left' => $a,
                    'right' => $b,
                    'satisfied' => $satisfiesAt($mid),
                ];
            }

            $last = $snappedPoints[count($snappedPoints) - 1];
            $openSegments[] = [
                'left' => $last,
                'right' => null,
                'satisfied' => $satisfiesAt($last['value'] + 1.5),
            ];
        }

        // Check exact point satisfaction for each breakpoint
        $pointSatisfied = [];
        foreach ($snappedPoints as $idx => $pt) {
            $pointSatisfied[$idx] = $satisfiesAt($pt['value']);
        }

        // Build raw satisfied intervals and merge across satisfied internal kinks
        $mergedIntervals = $this->mergeSegments($openSegments, $snappedPoints, $pointSatisfied);

        // Build final HP notation, critical points, and step-by-step explanation
        $opSym = $this->operatorSymbol($operator);
        $displayExpr = $this->formatDisplayExpression($lhsRaw).' '.$opSym.' '.$this->formatDisplayExpression($rhsRaw);

        $cases = $includeCases
            ? $this->buildAbsoluteCases($lhsRaw, $lhsAst, $operator, $rhsRaw, $rhsAst)
            : null;

        $outcome = $this->formatOutcome($mergedIntervals, $displayExpr, $kinks, $singularities, $equationRoots, $cases);

        return array_merge([
            'input' => [
                'mode' => 'general',
                'type' => str_contains($lhsRaw.$rhsRaw, '|') || stripos($lhsRaw.$rhsRaw, 'abs(') !== false ? 'absolute' : 'linear',
                'a' => 1,
                'b' => 0,
                'operator' => $operator,
                'operatorSymbol' => $opSym,
                'c' => 0,
                'expression' => $displayExpr,
                'rawExpression' => $displayExpr,
                'lhsExpression' => $this->formatDisplayExpression($lhsRaw),
                'rhsExpression' => $this->formatDisplayExpression($rhsRaw),
                'lhsNormalized' => $this->parser->preprocess($lhsRaw),
                'rhsNormalized' => $this->parser->preprocess($rhsRaw),
            ],
        ], $outcome);
    }

    public function evaluateAt(string $rawExpression, float $x): array
    {
        $normalizedOp = str_replace(['≤', '≥', '−', '–'], ['<=', '>=', '-', '-'], trim($rawExpression));
        if (! preg_match('/^(.+?)(<=|>=|<|>)(.+)$/', $normalizedOp, $m)) {
            throw new InvalidArgumentException('Ekspresi tidak valid.');
        }

        $lhsAst = $this->parser->parse(trim($m[1]));
        $operator = $m[2];
        $rhsAst = $this->parser->parse(trim($m[3]));

        $lhs = $this->parser->evaluate($lhsAst, $x);
        $rhs = $this->parser->evaluate($rhsAst, $x);

        $defined = $lhs['defined'] && $rhs['defined'];
        $satisfied = $defined && $this->compare($lhs['value'], $operator, $rhs['value']);

        return [
            'defined' => $defined,
            'lhsValue' => $defined ? $lhs['value'] : 0.0,
            'rhsValue' => $defined ? $rhs['value'] : 0.0,
            'satisfied' => $satisfied,
        ];
    }

    /**
     * Find all roots and domain boundaries of an AST on [-SCAN_RANGE, SCAN_RANGE].
     */
    private function findRoots(array $ast, int $depth = 0): array
    {
        if ($depth > 6) {
            return [];
        }

        $absArgs = [];
        $sqrtArgs = [];
        $denominators = [];
        $this->parser->collectFeatures($ast, $absArgs, $sqrtArgs, $denominators);

        $breaks = [];
        foreach ($absArgs as $arg) {
            $breaks = array_merge($breaks, $this->findRoots($arg, $depth + 1));
        }
        foreach ($sqrtArgs as $arg) {
            $breaks = array_merge($breaks, $this->findRoots($arg, $depth + 1));
        }
        foreach ($denominators as $den) {
            $breaks = array_merge($breaks, $this->findRoots($den, $depth + 1));
        }
        $breaks = $this->deduplicateSorted($breaks);

        $eval = fn (float $x): array => $this->parser->evaluate($ast, $x);

        // Build non-uniform dense grid: fine near 0, wider at far bounds
        $grid = [];
        for ($x = -self::SCAN_RANGE; $x <= self::SCAN_RANGE + 1e-9;) {
            $grid[] = $x;
            $absX = abs($x);
            if ($absX < 15) {
                $x += 0.25;
            } elseif ($absX < 50) {
                $x += 1.0;
            } else {
                $x += 4.0;
            }
        }
        foreach ($breaks as $b) {
            if ($b > -self::SCAN_RANGE && $b < self::SCAN_RANGE) {
                $grid[] = $b - 1e-4;
                $grid[] = $b;
                $grid[] = $b + 1e-4;
            }
        }
        sort($grid);
        $grid = $this->deduplicateSorted($grid, 1e-6);

        $roots = [];
        $n = count($grid);

        for ($i = 0; $i < $n - 1; $i++) {
            $x1 = $grid[$i];
            $x2 = $grid[$i + 1];
            $r1 = $eval($x1);
            $r2 = $eval($x2);

            // Domain boundary detection (e.g., sqrt(u) edge)
            if ($r1['defined'] !== $r2['defined']) {
                $edge = $this->bisectDomainEdge($eval, $x1, $x2, $r1['defined']);
                $re = $eval($edge);
                if ($re['defined'] && abs($re['value']) < 1e-4) {
                    $roots[] = $edge;
                }

                continue;
            }

            if (! $r1['defined'] || ! $r2['defined']) {
                continue;
            }

            $v1 = $r1['value'];
            $v2 = $r2['value'];

            if (abs($v1) < 1e-9) {
                $roots[] = $x1;
            }

            // Skip if crossing a known vertical asymptote discontinuity
            if (abs($v1 - $v2) > 500 && (($v1 > 0 && $v2 < 0) || ($v1 < 0 && $v2 > 0))) {
                $midCheck = $eval(($x1 + $x2) / 2.0);
                if (! $midCheck['defined'] || abs($midCheck['value']) > max(abs($v1), abs($v2))) {
                    continue;
                }
            }

            // Sign change => bisection root
            if (($v1 > 0 && $v2 < 0) || ($v1 < 0 && $v2 > 0)) {
                $root = $this->bisectRoot($eval, $x1, $x2);
                if ($root !== null) {
                    $roots[] = $root;
                }
            } elseif ($i < $n - 2) {
                // Check for tangent zero (local minimum of |f(x)|)
                $x3 = $grid[$i + 2];
                $r3 = $eval($x3);
                if ($r3['defined']) {
                    $a1 = abs($v1);
                    $a2 = abs($v2);
                    $a3 = abs($r3['value']);
                    if ($a2 <= $a1 && $a2 <= $a3 && $a2 < 2.0) {
                        $tangent = $this->minimizeAbs($eval, $x1, $x3);
                        $rt = $eval($tangent);
                        if ($rt['defined'] && abs($rt['value']) < 1e-6) {
                            $roots[] = $tangent;
                        }
                    }
                }
            }
        }

        return $this->deduplicateSorted($roots, 1e-5);
    }

    private function bisectRoot(callable $eval, float $a, float $b): ?float
    {
        $fa = $eval($a);
        $fb = $eval($b);
        if (! $fa['defined'] || ! $fb['defined']) {
            return null;
        }
        $va = $fa['value'];
        $vb = $fb['value'];

        for ($iter = 0; $iter < 60; $iter++) {
            $mid = ($a + $b) / 2.0;
            $fm = $eval($mid);
            if (! $fm['defined']) {
                return null;
            }
            $vm = $fm['value'];
            if (abs($vm) < 1e-13 || ($b - $a) < 1e-13) {
                return $mid;
            }
            if (($va > 0 && $vm > 0) || ($va < 0 && $vm < 0)) {
                $a = $mid;
                $va = $vm;
            } else {
                $b = $mid;
                $vb = $vm;
            }
        }

        $final = ($a + $b) / 2.0;
        $ff = $eval($final);

        return ($ff['defined'] && abs($ff['value']) < 1e-4) ? $final : null;
    }

    private function bisectDomainEdge(callable $eval, float $a, float $b, bool $aDefined): float
    {
        for ($iter = 0; $iter < 50; $iter++) {
            $mid = ($a + $b) / 2.0;
            $fm = $eval($mid);
            if ($fm['defined'] === $aDefined) {
                $a = $mid;
            } else {
                $b = $mid;
            }
        }

        return $aDefined ? $a : $b;
    }

    private function minimizeAbs(callable $eval, float $a, float $b): float
    {
        $phi = (sqrt(5.0) - 1.0) / 2.0;
        $c = $b - $phi * ($b - $a);
        $d = $a + $phi * ($b - $a);

        for ($iter = 0; $iter < 55; $iter++) {
            $fc = $eval($c);
            $fd = $eval($d);
            $vc = $fc['defined'] ? abs($fc['value']) : INF;
            $vd = $fd['defined'] ? abs($fd['value']) : INF;

            if ($vc < $vd) {
                $b = $d;
                $d = $c;
                $c = $b - $phi * ($b - $a);
            } else {
                $a = $c;
                $c = $d;
                $d = $a + $phi * ($b - $a);
            }
        }

        return ($a + $b) / 2.0;
    }

    private function mergeSegments(array $openSegments, array $points, array $pointSatisfied): array
    {
        $pieces = [];
        $segCount = count($openSegments);

        for ($i = 0; $i < $segCount; $i++) {
            $seg = $openSegments[$i];
            if ($seg['satisfied']) {
                $pieces[] = [
                    'left' => $seg['left'],
                    'leftClosed' => false,
                    'right' => $seg['right'],
                    'rightClosed' => false,
                ];
            }
            if ($i < count($points) && $pointSatisfied[$i]) {
                $pt = $points[$i];
                $pieces[] = [
                    'left' => $pt,
                    'leftClosed' => true,
                    'right' => $pt,
                    'rightClosed' => true,
                ];
            }
        }

        if (empty($pieces)) {
            return [];
        }

        // Merge contiguous pieces sharing the same boundary point
        $merged = [$pieces[0]];
        for ($i = 1; $i < count($pieces); $i++) {
            $prev = &$merged[count($merged) - 1];
            $curr = $pieces[$i];

            $sameBoundary = $prev['right'] !== null
                && $curr['left'] !== null
                && abs($prev['right']['value'] - $curr['left']['value']) < 1e-8;

            if ($sameBoundary && ($prev['rightClosed'] || $curr['leftClosed'])) {
                $prev['right'] = $curr['right'];
                $prev['rightClosed'] = $curr['rightClosed'];
            } else {
                $merged[] = $curr;
            }
            unset($prev);
        }

        return $merged;
    }

    private function formatOutcome(array $intervals, string $displayExpr, array $kinks, array $singularities, array $roots, ?array $cases = null): array
    {
        $steps = [];
        $steps[] = [
            'title' => 'Identifikasi Pertidaksamaan',
            'math' => $displayExpr,
            'detail' => 'Analisis domain definisi, titik pemecah harga mutlak (jika ada), dan akar persamaan batas.',
            'badge' => 'Mode Umum',
        ];

        if ($cases !== null) {
            if ($cases['combination'] === 'piecewise') {
                $steps[] = [
                    'title' => 'Uraikan Definisi Harga Mutlak Menjadi Dua Kasus',
                    'math' => $cases['positive']['initial'].'   |   '.$cases['negative']['initial'],
                    'detail' => 'Setiap bentuk harga mutlak |u| diuraikan menjadi cabang positif +(u) saat u ≥ 0 dan cabang negatif -(u) saat u < 0.',
                    'badge' => 'Dua Kasus |u|',
                ];
            } else {
                $combSym = $cases['combination'] === 'intersection' ? '∩' : '∪';
                $steps[] = [
                    'title' => 'Uraikan Menjadi Dua Kasus Harga Mutlak',
                    'math' => '('.$cases['positive']['initial'].')  '.$combSym.'  ('.$cases['negative']['initial'].')',
                    'detail' => $cases['combination'] === 'intersection'
                        ? 'Pecah harga mutlak terluar menjadi kasus positif dan negatif, lalu gabungkan dengan irisan (∩).'
                        : 'Pecah harga mutlak terluar menjadi kasus positif dan negatif, lalu gabungkan dengan gabungan (∪).',
                    'badge' => $cases['combinationLabel'],
                ];
                $steps[] = [
                    'title' => $cases['positive']['label'],
                    'math' => $cases['positive']['initial'].'  ⟹  '.$cases['positive']['result'],
                    'detail' => 'Selesaikan cabang positif tanpa mengubah tanda ekspresi di dalam harga mutlak.',
                    'badge' => null,
                ];
                $steps[] = [
                    'title' => $cases['negative']['label'],
                    'math' => $cases['negative']['initial'].'  ⟹  '.$cases['negative']['result'],
                    'detail' => 'Selesaikan cabang negatif dengan mengalikan tanda minus pada ekspresi di dalam harga mutlak.',
                    'badge' => null,
                ];
            }
        }

        $kinkSnapped = array_map(fn ($v) => $this->snapExact($v)['display'], $this->deduplicateSorted($kinks));
        $singSnapped = array_map(fn ($v) => $this->snapExact($v)['display'], $this->deduplicateSorted($singularities));
        $rootSnapped = array_map(fn ($v) => $this->snapExact($v)['display'], $this->deduplicateSorted($roots));

        if (! empty($kinkSnapped)) {
            $steps[] = [
                'title' => 'Titik Pemecah Harga Mutlak / Akar',
                'math' => 'x = '.implode(', ', $kinkSnapped),
                'detail' => 'Titik-titik di mana ekspresi di dalam tanda mutlak atau akar bernilai nol, membagi garis bilangan menjadi beberapa daerah.',
                'badge' => null,
            ];
        }

        if (! empty($singSnapped)) {
            $steps[] = [
                'title' => 'Syarat Penyebut Tidak Boleh Nol',
                'math' => 'x ≠ '.implode(', ', $singSnapped),
                'detail' => 'Nilai x yang membuat penyebut pecahan bernilai 0 dikecualikan dari himpunan penyelesaian (bulatan kosong).',
                'badge' => 'Pembagi ≠ 0',
            ];
        }

        if (! empty($rootSnapped)) {
            $steps[] = [
                'title' => 'Titik Batas Persamaan (Ruas Kiri = Ruas Kanan)',
                'math' => 'x = '.implode(', ', $rootSnapped),
                'detail' => 'Titik-titik perpotongan grafik ruas kiri dan ruas kanan yang menjadi batas interval penyelesaian.',
                'badge' => null,
            ];
        }

        // Empty set
        if (empty($intervals)) {
            $steps[] = [
                'title' => 'Kesimpulan Uji Interval',
                'math' => 'HP = ∅',
                'detail' => 'Tidak ada interval maupun titik pada garis bilangan yang memenuhi pertidaksamaan.',
                'badge' => 'Himpunan Kosong (∅)',
            ];

            return [
                'solution' => [
                    'status' => 'empty',
                    'specialCase' => 'empty',
                    'intervalNotation' => '∅',
                    'setNotation' => '∅ (Himpunan Kosong)',
                    'summary' => 'Tidak ada bilangan real yang memenuhi pertidaksamaan ini.',
                    'intervals' => [],
                    'criticalPoints' => [],
                    'combinationType' => 'empty',
                ],
                'cases' => $cases,
                'steps' => $steps,
            ];
        }

        // All real numbers
        if (count($intervals) === 1 && $intervals[0]['left'] === null && $intervals[0]['right'] === null) {
            $steps[] = [
                'title' => 'Kesimpulan Uji Interval',
                'math' => 'HP = (-∞, ∞)  atau  ℝ',
                'detail' => 'Seluruh bilangan real memenuhi pertidaksamaan ini.',
                'badge' => 'Seluruh Bilangan Real (ℝ)',
            ];

            return [
                'solution' => [
                    'status' => 'all_real',
                    'specialCase' => 'all_real',
                    'intervalNotation' => '(-∞, ∞)',
                    'setNotation' => '{x | x ∈ ℝ}',
                    'summary' => 'Seluruh bilangan real memenuhi pertidaksamaan ini.',
                    'intervals' => [[
                        'left' => null,
                        'leftDisplay' => '-∞',
                        'leftClosed' => false,
                        'right' => null,
                        'rightDisplay' => '∞',
                        'rightClosed' => false,
                    ]],
                    'criticalPoints' => [],
                    'combinationType' => 'all_real',
                ],
                'cases' => $cases,
                'steps' => $steps,
            ];
        }

        $intervalParts = [];
        $setParts = [];
        $formattedIntervals = [];
        $criticalMap = [];

        foreach ($intervals as $iv) {
            $l = $iv['left'];
            $r = $iv['right'];

            if ($l !== null && $r !== null && abs($l['value'] - $r['value']) < 1e-8) {
                $intervalParts[] = '{'.$l['display'].'}';
                $setParts[] = 'x = '.$l['display'];
                $formattedIntervals[] = [
                    'left' => $l['value'],
                    'leftDisplay' => $l['display'],
                    'leftDecimal' => $l['decimal'],
                    'leftClosed' => true,
                    'right' => $r['value'],
                    'rightDisplay' => $r['display'],
                    'rightDecimal' => $r['decimal'],
                    'rightClosed' => true,
                ];
                $criticalMap[$l['display']] = [
                    'value' => $l['value'],
                    'display' => $l['display'],
                    'decimal' => $l['decimal'],
                    'closed' => true,
                ];

                continue;
            }

            $lStr = $l === null ? '-∞' : $l['display'];
            $rStr = $r === null ? '∞' : $r['display'];
            $lBracket = ($l !== null && $iv['leftClosed']) ? '[' : '(';
            $rBracket = ($r !== null && $iv['rightClosed']) ? ']' : ')';

            $intervalParts[] = $lBracket.$lStr.', '.$rStr.$rBracket;

            if ($l === null && $r !== null) {
                $setParts[] = 'x '.($iv['rightClosed'] ? '≤' : '<').' '.$r['display'];
            } elseif ($l !== null && $r === null) {
                $setParts[] = 'x '.($iv['leftClosed'] ? '≥' : '>').' '.$l['display'];
            } elseif ($l !== null && $r !== null) {
                if ($iv['leftClosed'] && $iv['rightClosed'] && abs($l['value'] - $r['value']) < 1e-8) {
                    $setParts[] = 'x = '.$l['display'];
                } else {
                    $lOp = $iv['leftClosed'] ? '≤' : '<';
                    $rOp = $iv['rightClosed'] ? '≤' : '<';
                    $setParts[] = "{$l['display']} {$lOp} x {$rOp} {$r['display']}";
                }
            }

            $formattedIntervals[] = [
                'left' => $l['value'] ?? null,
                'leftDisplay' => $lStr,
                'leftDecimal' => $l['decimal'] ?? null,
                'leftClosed' => $iv['leftClosed'],
                'right' => $r['value'] ?? null,
                'rightDisplay' => $rStr,
                'rightDecimal' => $r['decimal'] ?? null,
                'rightClosed' => $iv['rightClosed'],
            ];

            if ($l !== null) {
                $existing = $criticalMap[$l['display']] ?? null;
                $criticalMap[$l['display']] = [
                    'value' => $l['value'],
                    'display' => $l['display'],
                    'decimal' => $l['decimal'],
                    'closed' => ($existing['closed'] ?? false) || $iv['leftClosed'],
                ];
            }
            if ($r !== null) {
                $existing = $criticalMap[$r['display']] ?? null;
                $criticalMap[$r['display']] = [
                    'value' => $r['value'],
                    'display' => $r['display'],
                    'decimal' => $r['decimal'],
                    'closed' => ($existing['closed'] ?? false) || $iv['rightClosed'],
                ];
            }
        }

        $criticalPoints = array_values($criticalMap);
        usort($criticalPoints, fn ($a, $b) => $a['value'] <=> $b['value']);

        $hpInterval = implode(' ∪ ', $intervalParts);
        $hpSet = '{x | '.implode(' atau ', $setParts).', x ∈ ℝ}';

        $steps[] = [
            'title' => 'Uji Interval & Gabungkan Daerah Memenuhi',
            'math' => 'HP = '.$hpInterval,
            'detail' => 'Uji nilai x di tiap selang antara titik-titik batas untuk menentukan daerah yang memenuhi pertidaksamaan.',
            'badge' => count($formattedIntervals) > 1 ? 'Gabungan (∪)' : null,
        ];

        $isSinglePoint = count($formattedIntervals) === 1
            && $formattedIntervals[0]['left'] !== null
            && $formattedIntervals[0]['right'] !== null
            && abs($formattedIntervals[0]['left'] - $formattedIntervals[0]['right']) < 1e-8;

        return [
            'solution' => [
                'status' => $isSinglePoint ? 'point' : (count($formattedIntervals) > 1 ? 'union' : 'interval'),
                'specialCase' => $isSinglePoint ? 'single_point' : null,
                'intervalNotation' => $hpInterval,
                'setNotation' => $hpSet,
                'summary' => 'Diperoleh dari uji tanda & batas pada garis bilangan untuk '.$displayExpr.'.',
                'intervals' => $formattedIntervals,
                'criticalPoints' => $criticalPoints,
                'combinationType' => count($formattedIntervals) > 1 ? 'union' : ($isSinglePoint ? 'point' : 'single'),
            ],
            'cases' => $cases,
            'steps' => $steps,
        ];
    }

    private function buildAbsoluteCases(string $lhsRaw, array $lhsAst, string $operator, string $rhsRaw, array $rhsAst): ?array
    {
        $opSym = $this->operatorSymbol($operator);
        $rhsDisplay = $this->formatDisplayExpression($rhsRaw);

        // 1. Top-level |U(x)| (op) R(x)
        if ($lhsAst['kind'] === 'func' && $lhsAst['name'] === 'abs') {
            $innerRaw = $this->extractOuterAbsInner($lhsRaw) ?? $this->formatAst($lhsAst['arg']);
            $innerDisplay = $this->formatDisplayExpression($innerRaw);

            $case1 = $this->solve("({$innerRaw}) {$operator} ({$rhsRaw})", false);
            $case2 = $this->solve("-({$innerRaw}) {$operator} ({$rhsRaw})", false);

            $isIntersection = $operator === '<' || $operator === '<=';

            return [
                'combination' => $isIntersection ? 'intersection' : 'union',
                'combinationLabel' => $isIntersection ? 'Irisan (∩)' : 'Gabungan (∪)',
                'positive' => [
                    'label' => 'Kasus 1: '.$innerDisplay,
                    'initial' => "{$innerDisplay} {$opSym} {$rhsDisplay}",
                    'result' => 'HP₁ = '.$case1['solution']['intervalNotation'],
                    'flipped' => false,
                ],
                'negative' => [
                    'label' => 'Kasus 2: -('.$innerDisplay.')',
                    'initial' => "-({$innerDisplay}) {$opSym} {$rhsDisplay}",
                    'expanded' => "-{$innerDisplay} {$opSym} {$rhsDisplay}",
                    'result' => 'HP₂ = '.$case2['solution']['intervalNotation'],
                    'flipped' => false,
                ],
            ];
        }

        // 2. Expression contains inner |u| (e.g. |x - 1| + |x + 2| < 5)
        $absArgs = [];
        $sqrtArgs = [];
        $denoms = [];
        $this->parser->collectFeatures($lhsAst, $absArgs, $sqrtArgs, $denoms);
        $this->parser->collectFeatures($rhsAst, $absArgs, $sqrtArgs, $denoms);

        if (empty($absArgs)) {
            return null;
        }

        $uStr = $this->formatAst($absArgs[0]);

        return [
            'combination' => 'piecewise',
            'combinationLabel' => 'Definisi +(u) & -(u)',
            'positive' => [
                'label' => "Kasus 1: {$uStr} ≥ 0 (Positif)",
                'initial' => "|{$uStr}| = +({$uStr})",
                'result' => "Untuk daerah {$uStr} ≥ 0",
                'flipped' => false,
            ],
            'negative' => [
                'label' => "Kasus 2: {$uStr} < 0 (Negatif)",
                'initial' => "|{$uStr}| = -({$uStr})",
                'expanded' => "Cabang negatif -({$uStr})",
                'result' => "Untuk daerah {$uStr} < 0",
                'flipped' => false,
            ],
        ];
    }

    private function extractOuterAbsInner(string $raw): ?string
    {
        $s = trim($raw);
        if (str_starts_with($s, '|') && str_ends_with($s, '|')) {
            return trim(substr($s, 1, -1));
        }
        if (stripos($s, 'abs(') === 0 && str_ends_with($s, ')')) {
            return trim(substr($s, 4, -1));
        }

        return null;
    }

    private function formatAst(array $node): string
    {
        return match ($node['kind']) {
            'number' => abs((float) $node['value']) < 1e-12
                ? '0'
                : rtrim(rtrim(number_format((float) $node['value'], 4, '.', ''), '0'), '.'),
            'var' => 'x',
            'neg' => '-'.($node['arg']['kind'] === 'binop' ? '('.$this->formatAst($node['arg']).')' : $this->formatAst($node['arg'])),
            'func' => $node['name'] === 'abs'
                ? '|'.$this->formatAst($node['arg']).'|'
                : '√('.$this->formatAst($node['arg']).')',
            'binop' => (function () use ($node) {
                $l = $this->formatAst($node['left']);
                $r = $this->formatAst($node['right']);
                if ($node['op'] === '*') {
                    if ($node['right']['kind'] === 'var' && $node['left']['kind'] === 'number') {
                        return $l.'x';
                    }

                    return "{$l}·{$r}";
                }
                if ($node['op'] === '^') {
                    return "{$l}^{$r}";
                }
                if ($node['op'] === '/') {
                    return "({$l})/({$r})";
                }

                return "{$l} {$node['op']} {$r}";
            })(),
            default => '',
        };
    }

    /**
     * Snap floating value to integer or exact small-denominator fraction using continued fractions.
     */
    private function snapExact(float $val): array
    {
        if (abs($val) < 1e-9) {
            return ['value' => 0.0, 'display' => '0', 'decimal' => 0.0];
        }

        $rounded = round($val);
        if (abs($val - $rounded) < 1e-7) {
            $iv = (int) $rounded;

            return ['value' => (float) $iv, 'display' => (string) $iv, 'decimal' => (float) $iv];
        }

        $sign = $val < 0 ? -1 : 1;
        $x = abs($val);
        $h1 = 1;
        $h2 = 0;
        $k1 = 0;
        $k2 = 1;
        $b = $x;

        for ($i = 0; $i < 18; $i++) {
            $a = floor($b);
            $aux = $h1;
            $h1 = $a * $h1 + $h2;
            $h2 = $aux;
            $aux = $k1;
            $k1 = $a * $k1 + $k2;
            $k2 = $aux;

            if ($k1 > 1000) {
                break;
            }

            $approx = $h1 / $k1;
            if (abs($x - $approx) < 1e-7) {
                $p = (int) round($sign * $h1);
                $q = (int) round($k1);

                return [
                    'value' => $p / $q,
                    'display' => $q === 1 ? (string) $p : "{$p}/{$q}",
                    'decimal' => round($p / $q, 4),
                ];
            }

            $rem = $b - $a;
            if ($rem < 1e-12) {
                break;
            }
            $b = 1.0 / $rem;
        }

        $dec = round($val, 4);

        return [
            'value' => $val,
            'display' => rtrim(rtrim(number_format($dec, 4, '.', ''), '0'), '.'),
            'decimal' => $dec,
        ];
    }

    private function deduplicateSorted(array $nums, float $tol = 1e-5): array
    {
        if (empty($nums)) {
            return [];
        }
        sort($nums);
        $out = [$nums[0]];
        for ($i = 1; $i < count($nums); $i++) {
            if (abs($nums[$i] - $out[count($out) - 1]) > $tol) {
                $out[] = $nums[$i];
            }
        }

        return $out;
    }

    private function deduplicateSnapped(array $snapped): array
    {
        if (empty($snapped)) {
            return [];
        }
        usort($snapped, fn ($a, $b) => $a['value'] <=> $b['value']);
        $out = [$snapped[0]];
        for ($i = 1; $i < count($snapped); $i++) {
            if (abs($snapped[$i]['value'] - $out[count($out) - 1]['value']) > 1e-6) {
                $out[] = $snapped[$i];
            }
        }

        return $out;
    }

    private function compare(float $lhs, string $operator, float $rhs): bool
    {
        return match ($operator) {
            '<' => $lhs < $rhs - self::EPS,
            '<=' => $lhs <= $rhs + self::EPS,
            '>' => $lhs > $rhs + self::EPS,
            '>=' => $lhs >= $rhs - self::EPS,
            default => false,
        };
    }

    private function operatorSymbol(string $operator): string
    {
        return match ($operator) {
            '<' => '<',
            '<=' => '≤',
            '>' => '>',
            '>=' => '≥',
            default => $operator,
        };
    }

    private function formatDisplayExpression(string $raw): string
    {
        $clean = trim(preg_replace('/\s+/', ' ', $raw) ?? $raw);

        return str_replace(['<=', '>='], ['≤', '≥'], $clean);
    }
}
