<?php

namespace App\Services;

use InvalidArgumentException;

class InequalitySolver
{
    public const VALID_TYPES = ['linear', 'absolute'];
    public const VALID_OPERATORS = ['<', '<=', '>', '>='];

    private const EPS = 1e-12;

    public function __construct(
        private readonly ?GeneralInequalityEngine $generalEngine = null
    ) {}

    /**
     * Solve any inequality expression: uses exact linear/single-abs solver when applicable,
     * and falls back to GeneralInequalityEngine for nested |...|, powers, fractions, or sqrt.
     */
    public function solveExpression(string $raw): array
    {
        try {
            $parsed = $this->parseExpression($raw);
            return $this->solve(
                $parsed['type'],
                $parsed['a'],
                $parsed['b'],
                $parsed['operator'],
                $parsed['c']
            );
        } catch (InvalidArgumentException) {
            $engine = $this->generalEngine ?? new GeneralInequalityEngine(new MathExpressionParser());
            return $engine->solve($raw);
        }
    }

    public function evaluateExpressionAt(string $raw, float $x): array
    {
        $engine = $this->generalEngine ?? new GeneralInequalityEngine(new MathExpressionParser());
        return $engine->evaluateAt($raw, $x);
    }

    /**
     * Solve a linear or absolute-value inequality of the form:
     *   linear:   a*x + b (op) c
     *   absolute: |a*x + b| (op) c
     */
    public function solve(string $type, float $a, float $b, string $operator, float $c): array
    {
        if (! in_array($type, self::VALID_TYPES, true)) {
            throw new InvalidArgumentException("Tipe pertidaksamaan tidak valid: {$type}");
        }

        if (! in_array($operator, self::VALID_OPERATORS, true)) {
            throw new InvalidArgumentException("Operator pertidaksamaan tidak valid: {$operator}");
        }

        $a = $this->cleanZero($a);
        $b = $this->cleanZero($b);
        $c = $this->cleanZero($c);

        $expressionDisplay = $this->formatInequality($type, $a, $b, $operator, $c);
        $lhsExpression = $this->formatLinearExpression($a, $b);

        if ($type === 'linear') {
            $result = $this->solveLinear($a, $b, $operator, $c, $lhsExpression);
        } else {
            $result = $this->solveAbsolute($a, $b, $operator, $c, $lhsExpression);
        }

        return array_merge([
            'input' => [
                'mode' => 'structured',
                'type' => $type,
                'a' => $a,
                'b' => $b,
                'operator' => $operator,
                'operatorSymbol' => $this->operatorSymbol($operator),
                'c' => $c,
                'expression' => $expressionDisplay,
                'rawExpression' => $expressionDisplay,
                'lhsExpression' => $lhsExpression,
                'rhsExpression' => $this->formatNumber($c),
            ],
        ], $result);
    }

    /**
     * Parse a free-form inequality string such as:
     * "3x - 2 >= 4", "|2x + 1| >= 5", "-2x + 4 > 0", "|x - 2| < 3"
     */
    public function parseExpression(string $raw): array
    {
        $normalized = str_replace(
            ['≤', '≥', '−', '–', ' ', "\t", "\n", "\r"],
            ['<=', '>=', '-', '-', '', '', '', ''],
            trim($raw)
        );

        if ($normalized === '') {
            throw new InvalidArgumentException('Ekspresi pertidaksamaan tidak boleh kosong.');
        }

        if (! preg_match('/^(.+?)(<=|>=|<|>)(.+)$/', $normalized, $matches)) {
            throw new InvalidArgumentException('Format harus memuat tanda <, <=, >, atau >= (contoh: |2x + 1| >= 5).');
        }

        $lhs = $matches[1];
        $operator = $matches[2];
        $rhs = $matches[3];

        if (! preg_match('/^[+-]?(?:\d+(?:\.\d+)?|\.\d+)$/', $rhs)) {
            throw new InvalidArgumentException('Ruas kanan (c) harus berupa bilangan real (contoh: 4 atau -2).');
        }
        $c = (float) $rhs;

        $type = 'linear';
        if (str_starts_with($lhs, '|') && str_ends_with($lhs, '|')) {
            $type = 'absolute';
            $lhs = substr($lhs, 1, -1);
            if ($lhs === '' || str_contains($lhs, '|')) {
                throw new InvalidArgumentException('Format harga mutlak tidak valid.');
            }
        } elseif (str_contains($lhs, '|')) {
            throw new InvalidArgumentException('Tanda kurung mutlak |...| harus mengapit ekspresi ax + b di ruas kiri.');
        }

        [$a, $b] = $this->parseLinearTerms($lhs);

        return [
            'type' => $type,
            'a' => $a,
            'b' => $b,
            'operator' => $operator,
            'c' => $c,
        ];
    }

    /**
     * Parse linear expression in x such as "3x-2", "-x+4", "5-2x", "x", "7".
     *
     * @return array{0: float, 1: float}
     */
    private function parseLinearTerms(string $expr): array
    {
        $expr = strtolower($expr);
        if (! preg_match('/^[+-]?(?:(?:\d+(?:\.\d+)?|\.\d+)?x|(?:\d+(?:\.\d+)?|\.\d+))(?:[+-](?:(?:\d+(?:\.\d+)?|\.\d+)?x|(?:\d+(?:\.\d+)?|\.\d+)))*$/', $expr)) {
            throw new InvalidArgumentException('Ruas kiri harus berbentuk ax + b (contoh: 3x - 2 atau -2x + 4).');
        }

        preg_match_all('/[+-]?(?:(?:\d+(?:\.\d+)?|\.\d+)?x|(?:\d+(?:\.\d+)?|\.\d+))/', $expr, $termMatches);

        $a = 0.0;
        $b = 0.0;

        foreach ($termMatches[0] as $term) {
            if (str_ends_with($term, 'x')) {
                $coef = substr($term, 0, -1);
                if ($coef === '' || $coef === '+') {
                    $a += 1.0;
                } elseif ($coef === '-') {
                    $a -= 1.0;
                } else {
                    $a += (float) $coef;
                }
            } else {
                $b += (float) $term;
            }
        }

        return [$this->cleanZero($a), $this->cleanZero($b)];
    }

    private function solveLinear(float $a, float $b, string $operator, float $c, string $lhsExpression): array
    {
        $opSym = $this->operatorSymbol($operator);
        $steps = [];
        $steps[] = [
            'title' => 'Bentuk Pertidaksamaan Awal',
            'math' => $this->formatInequality('linear', $a, $b, $operator, $c),
            'detail' => 'Identifikasi koefisien x (a = ' . $this->formatNumber($a) . '), konstanta b = ' . $this->formatNumber($b) . ', dan ruas kanan c = ' . $this->formatNumber($c) . '.',
            'badge' => null,
        ];

        $rhs = $this->cleanZero($c - $b);

        if (abs($b) >= self::EPS) {
            $bMoved = $b > 0 ? ' - ' . $this->formatNumber($b) : ' + ' . $this->formatNumber(abs($b));
            $steps[] = [
                'title' => 'Pindahkan Konstanta ke Ruas Kanan',
                'math' => $this->formatAx($a) . ' ' . $opSym . ' ' . $this->formatNumber($c) . $bMoved . '  ⟹  ' . $this->formatAx($a) . ' ' . $opSym . ' ' . $this->formatNumber($rhs),
                'detail' => 'Kurangkan kedua ruas dengan ' . $this->formatNumber($b) . ' untuk mengisolasi suku yang memuat variabel x.',
                'badge' => null,
            ];
        }

        // Special case a = 0
        if (abs($a) < self::EPS) {
            $isAlwaysTrue = $this->compare($b, $operator, $c);
            $truthLabel = $isAlwaysTrue ? 'Pernyataan selalu BENAR' : 'Pernyataan selalu SALAH';
            $steps[] = [
                'title' => 'Evaluasi Kasus Khusus (a = 0)',
                'math' => $this->formatNumber($b) . ' ' . $opSym . ' ' . $this->formatNumber($c) . ' (' . $truthLabel . ')',
                'detail' => $isAlwaysTrue
                    ? 'Karena koefisien x bernilai 0 dan perbandingan konstanta bernilai benar, semua bilangan real memenuhi pertidaksamaan.'
                    : 'Karena koefisien x bernilai 0 dan perbandingan konstanta bernilai salah, tidak ada bilangan real yang memenuhi pertidaksamaan.',
                'badge' => $isAlwaysTrue ? 'Seluruh Bilangan Real' : 'Himpunan Kosong',
            ];

            return $this->buildConstantOutcome($isAlwaysTrue, $steps);
        }

        $flipped = $a < 0;
        $finalOp = $flipped ? $this->flipOperator($operator) : $operator;
        $finalOpSym = $this->operatorSymbol($finalOp);
        $bound = $this->exactDivision($rhs, $a);

        $steps[] = [
            'title' => $flipped ? 'Bagi Kedua Ruas dengan Bilangan Negatif' : 'Bagi Kedua Ruas dengan Koefisien a',
            'math' => 'x ' . $finalOpSym . ' ' . $this->formatFractionDivision($rhs, $a, $bound['display']),
            'detail' => $flipped
                ? 'Karena dibagi bilangan negatif (a = ' . $this->formatNumber($a) . ' < 0), tanda pertidaksamaan ' . $opSym . ' berbalik menjadi ' . $finalOpSym . '.'
                : 'Karena dibagi bilangan positif (a = ' . $this->formatNumber($a) . ' > 0), tanda pertidaksamaan ' . $opSym . ' tetap.',
            'badge' => $flipped ? 'Tanda Berbalik (a < 0)' : null,
        ];

        $closed = $finalOp === '<=' || $finalOp === '>=';
        $isLeftRay = $finalOp === '<' || $finalOp === '<=';

        if ($isLeftRay) {
            $interval = [
                'left' => null,
                'leftDisplay' => '-∞',
                'leftClosed' => false,
                'right' => $bound['value'],
                'rightDisplay' => $bound['display'],
                'rightDecimal' => $bound['decimal'],
                'rightClosed' => $closed,
            ];
            $hpInterval = '(-∞, ' . $bound['display'] . ($closed ? ']' : ')');
            $hpSet = '{x ∈ ℝ | x ' . $finalOpSym . ' ' . $bound['display'] . '}';
        } else {
            $interval = [
                'left' => $bound['value'],
                'leftDisplay' => $bound['display'],
                'leftDecimal' => $bound['decimal'],
                'leftClosed' => $closed,
                'right' => null,
                'rightDisplay' => '∞',
                'rightClosed' => false,
            ];
            $hpInterval = ($closed ? '[' : '(') . $bound['display'] . ', ∞)';
            $hpSet = '{x ∈ ℝ | x ' . $finalOpSym . ' ' . $bound['display'] . '}';
        }

        return [
            'solution' => [
                'status' => 'interval',
                'specialCase' => $flipped ? 'sign_flipped' : null,
                'intervalNotation' => $hpInterval,
                'setNotation' => $hpSet,
                'summary' => $flipped
                    ? 'Tanda pertidaksamaan berbalik saat dibagi bilangan negatif ' . $this->formatNumber($a) . '.'
                    : 'Titik batas di x = ' . $bound['display'] . ' dengan ' . ($closed ? 'bulatan penuh' : 'bulatan kosong') . '.',
                'intervals' => [$interval],
                'criticalPoints' => [
                    [
                        'value' => $bound['value'],
                        'display' => $bound['display'],
                        'decimal' => $bound['decimal'],
                        'closed' => $closed,
                    ],
                ],
                'combinationType' => 'single',
            ],
            'cases' => null,
            'steps' => $steps,
        ];
    }

    private function solveAbsolute(float $a, float $b, string $operator, float $c, string $lhsExpression): array
    {
        $opSym = $this->operatorSymbol($operator);
        $absExpr = '|' . $lhsExpression . '|';
        $steps = [];

        $steps[] = [
            'title' => 'Bentuk Pertidaksamaan Harga Mutlak',
            'math' => $absExpr . ' ' . $opSym . ' ' . $this->formatNumber($c),
            'detail' => 'Ingat sifat dasar sistem bilangan real: nilai mutlak |u| ≥ 0 untuk setiap bilangan real u.',
            'badge' => null,
        ];

        // Special case: a == 0 => |b| (op) c
        if (abs($a) < self::EPS) {
            $absB = abs($b);
            $isAlwaysTrue = $this->compare($absB, $operator, $c);
            $steps[] = [
                'title' => 'Evaluasi Nilai Konstan (a = 0)',
                'math' => '|' . $this->formatNumber($b) . '| = ' . $this->formatNumber($absB) . ' ' . $opSym . ' ' . $this->formatNumber($c),
                'detail' => $isAlwaysTrue
                    ? 'Perbandingan konstan bernilai BENAR untuk semua x ∈ ℝ.'
                    : 'Perbandingan konstan bernilai SALAH untuk semua x ∈ ℝ.',
                'badge' => $isAlwaysTrue ? 'Seluruh Bilangan Real' : 'Himpunan Kosong',
            ];

            return $this->buildConstantOutcome($isAlwaysTrue, $steps);
        }

        // Special case: c < 0
        if ($c < 0) {
            $isEmpty = $operator === '<' || $operator === '<=';
            if ($isEmpty) {
                $steps[] = [
                    'title' => 'Analisis Ruas Kanan Negatif (c < 0)',
                    'math' => $absExpr . ' ≥ 0 > ' . $this->formatNumber($c),
                    'detail' => 'Harga mutlak tidak pernah bernilai negatif, sehingga tidak mungkin kurang dari ' . $this->formatNumber($c) . '. Maka himpunan penyelesaian adalah himpunan kosong.',
                    'badge' => 'Kasus Khusus: Himpunan Kosong (∅)',
                ];

                return $this->buildConstantOutcome(false, $steps, 'Harga mutlak tidak pernah negatif.');
            }

            $steps[] = [
                'title' => 'Analisis Ruas Kanan Negatif (c < 0)',
                'math' => $absExpr . ' ≥ 0 > ' . $this->formatNumber($c),
                'detail' => 'Karena harga mutlak selalu tak-negatif (≥ 0), nilainya pasti lebih besar dari bilangan negatif ' . $this->formatNumber($c) . ' untuk setiap x ∈ ℝ.',
                'badge' => 'Kasus Khusus: Seluruh Bilangan Real (ℝ)',
            ];

            return $this->buildConstantOutcome(true, $steps, 'Harga mutlak selalu lebih besar dari bilangan negatif.');
        }

        // Special case: c == 0
        if (abs($c) < self::EPS) {
            $x0 = $this->exactDivision(-$b, $a);

            if ($operator === '<') {
                $steps[] = [
                    'title' => 'Analisis Kasus Batas (c = 0, tanda <)',
                    'math' => $absExpr . ' < 0  ⟹  Tidak ada solusi',
                    'detail' => 'Karena |u| ≥ 0 untuk semua u ∈ ℝ, tidak ada nilai x yang membuat ' . $absExpr . ' < 0.',
                    'badge' => 'Kasus Khusus: Himpunan Kosong (∅)',
                ];
                return $this->buildConstantOutcome(false, $steps, 'Harga mutlak tidak pernah bernilai negatif.');
            }

            if ($operator === '>=') {
                $steps[] = [
                    'title' => 'Analisis Kasus Batas (c = 0, tanda ≥)',
                    'math' => $absExpr . ' ≥ 0  ⟹  Selalu benar untuk setiap x ∈ ℝ',
                    'detail' => 'Sesuai definisi harga mutlak, |u| ≥ 0 selalu terpenuhi untuk setiap bilangan real x.',
                    'badge' => 'Kasus Khusus: Seluruh Bilangan Real (ℝ)',
                ];
                return $this->buildConstantOutcome(true, $steps, 'Harga mutlak selalu ≥ 0 untuk setiap x ∈ ℝ.');
            }

            if ($operator === '<=') {
                $steps[] = [
                    'title' => 'Analisis Kasus Batas (c = 0, tanda ≤)',
                    'math' => $absExpr . ' ≤ 0  ⟺  ' . $lhsExpression . ' = 0  ⟹  x = ' . $x0['display'],
                    'detail' => 'Karena |u| tidak pernah negatif, |u| ≤ 0 hanya terpenuhi saat |u| = 0, yakni satu titik tunggal x = ' . $x0['display'] . '.',
                    'badge' => 'Kasus Khusus: Titik Tunggal',
                ];

                return [
                    'solution' => [
                        'status' => 'point',
                        'specialCase' => 'single_point',
                        'intervalNotation' => '{' . $x0['display'] . '}',
                        'setNotation' => '{x ∈ ℝ | x = ' . $x0['display'] . '}',
                        'summary' => 'Hanya terpenuhi pada titik tunggal x = ' . $x0['display'] . '.',
                        'intervals' => [
                            [
                                'left' => $x0['value'],
                                'leftDisplay' => $x0['display'],
                                'leftDecimal' => $x0['decimal'],
                                'leftClosed' => true,
                                'right' => $x0['value'],
                                'rightDisplay' => $x0['display'],
                                'rightDecimal' => $x0['decimal'],
                                'rightClosed' => true,
                            ],
                        ],
                        'criticalPoints' => [
                            [
                                'value' => $x0['value'],
                                'display' => $x0['display'],
                                'decimal' => $x0['decimal'],
                                'closed' => true,
                            ],
                        ],
                        'combinationType' => 'point',
                    ],
                    'cases' => null,
                    'steps' => $steps,
                ];
            }

            // operator === '>'
            $steps[] = [
                'title' => 'Analisis Kasus Batas (c = 0, tanda >)',
                'math' => $absExpr . ' > 0  ⟺  ' . $lhsExpression . ' ≠ 0  ⟹  x ≠ ' . $x0['display'],
                'detail' => 'Nilai mutlak positif untuk semua x ∈ ℝ kecuali tepat saat ' . $lhsExpression . ' = 0 (yaitu x = ' . $x0['display'] . ').',
                'badge' => 'Kasus Khusus: Semua Real Kecuali Satu Titik',
            ];

            return [
                'solution' => [
                    'status' => 'union',
                    'specialCase' => 'punctured_real',
                    'intervalNotation' => '(-∞, ' . $x0['display'] . ') ∪ (' . $x0['display'] . ', ∞)',
                    'setNotation' => '{x ∈ ℝ | x ≠ ' . $x0['display'] . '}',
                    'summary' => 'Memenuhi seluruh bilangan real kecuali x = ' . $x0['display'] . ' (bulatan kosong).',
                    'intervals' => [
                        [
                            'left' => null,
                            'leftDisplay' => '-∞',
                            'leftClosed' => false,
                            'right' => $x0['value'],
                            'rightDisplay' => $x0['display'],
                            'rightDecimal' => $x0['decimal'],
                            'rightClosed' => false,
                        ],
                        [
                            'left' => $x0['value'],
                            'leftDisplay' => $x0['display'],
                            'leftDecimal' => $x0['decimal'],
                            'leftClosed' => false,
                            'right' => null,
                            'rightDisplay' => '∞',
                            'rightClosed' => false,
                        ],
                    ],
                    'criticalPoints' => [
                        [
                            'value' => $x0['value'],
                            'display' => $x0['display'],
                            'decimal' => $x0['decimal'],
                            'closed' => false,
                        ],
                    ],
                    'combinationType' => 'union',
                ],
                'cases' => null,
                'steps' => $steps,
            ];
        }

        // General case: c > 0 and a != 0
        $isIntersection = $operator === '<' || $operator === '<=';
        $closed = $operator === '<=' || $operator === '>=';
        $combineWord = $isIntersection ? 'Irisan (∩)' : 'Gabungan (∪)';

        $steps[] = [
            'title' => 'Uraikan Menjadi Dua Kasus Harga Mutlak',
            'math' => $isIntersection
                ? '(' . $lhsExpression . ' ' . $opSym . ' ' . $this->formatNumber($c) . ')  ∩  (-(' . $lhsExpression . ') ' . $opSym . ' ' . $this->formatNumber($c) . ')'
                : '(' . $lhsExpression . ' ' . $opSym . ' ' . $this->formatNumber($c) . ')  ∪  (-(' . $lhsExpression . ') ' . $opSym . ' ' . $this->formatNumber($c) . ')',
            'detail' => $isIntersection
                ? 'Untuk tanda ' . $opSym . ' dengan c > 0, kedua kasus ax + b dan -(ax + b) digabung dengan irisan (∩).'
                : 'Untuk tanda ' . $opSym . ' dengan c > 0, kedua kasus ax + b dan -(ax + b) digabung dengan gabungan (∪).',
            'badge' => $combineWord,
        ];

        // Case 1: ax + b (op) c
        $rhs1 = $this->cleanZero($c - $b);
        $flipped1 = $a < 0;
        $op1 = $flipped1 ? $this->flipOperator($operator) : $operator;
        $op1Sym = $this->operatorSymbol($op1);
        $bound1 = $this->exactDivision($rhs1, $a);

        $case1Steps = [
            $lhsExpression . ' ' . $opSym . ' ' . $this->formatNumber($c),
        ];
        if (abs($b) >= self::EPS) {
            $case1Steps[] = $this->formatAx($a) . ' ' . $opSym . ' ' . $this->formatNumber($rhs1);
        }
        $case1Steps[] = 'x ' . $op1Sym . ' ' . $bound1['display'] . ($flipped1 ? '  (tanda berbalik)' : '');

        $steps[] = [
            'title' => 'Kasus 1: Bentuk Positif (ax + b)',
            'math' => implode('  ⟹  ', $case1Steps),
            'detail' => $flipped1
                ? 'Selesaikan ' . $lhsExpression . ' ' . $opSym . ' ' . $this->formatNumber($c) . '. Karena dibagi a = ' . $this->formatNumber($a) . ' < 0, tanda berbalik menjadi ' . $op1Sym . '.'
                : 'Selesaikan ' . $lhsExpression . ' ' . $opSym . ' ' . $this->formatNumber($c) . ' untuk memperoleh batas pertama.',
            'badge' => $flipped1 ? 'Tanda Berbalik' : null,
        ];

        // Case 2: -(ax + b) (op) c => -ax - b (op) c => -ax (op) c + b
        $negA = $this->cleanZero(-$a);
        $negB = $this->cleanZero(-$b);
        $negExpr = $this->formatLinearExpression($negA, $negB);
        $rhs2 = $this->cleanZero($c + $b);
        $flipped2 = $negA < 0;
        $op2 = $flipped2 ? $this->flipOperator($operator) : $operator;
        $op2Sym = $this->operatorSymbol($op2);
        $bound2 = $this->exactDivision($rhs2, $negA);

        $case2Steps = [
            '-(' . $lhsExpression . ') ' . $opSym . ' ' . $this->formatNumber($c),
            $negExpr . ' ' . $opSym . ' ' . $this->formatNumber($c),
        ];
        if (abs($b) >= self::EPS) {
            $case2Steps[] = $this->formatAx($negA) . ' ' . $opSym . ' ' . $this->formatNumber($rhs2);
        }
        $case2Steps[] = 'x ' . $op2Sym . ' ' . $bound2['display'] . ($flipped2 ? '  (tanda berbalik)' : '');

        $steps[] = [
            'title' => 'Kasus 2: Bentuk Negatif (-(ax + b))',
            'math' => implode('  ⟹  ', $case2Steps),
            'detail' => $flipped2
                ? 'Kalikan tanda negatif ke dalam kurung menjadi ' . $negExpr . ' ' . $opSym . ' ' . $this->formatNumber($c) . '. Saat dibagi ' . $this->formatNumber($negA) . ' < 0, tanda berbalik menjadi ' . $op2Sym . '.'
                : 'Kalikan tanda negatif ke dalam kurung menjadi ' . $negExpr . ' ' . $opSym . ' ' . $this->formatNumber($c) . ', lalu bagi dengan ' . $this->formatNumber($negA) . '.',
            'badge' => $flipped2 ? 'Tanda Berbalik' : null,
        ];

        // Order bounds left < right
        if ($bound1['value'] <= $bound2['value']) {
            $leftBound = $bound1;
            $rightBound = $bound2;
        } else {
            $leftBound = $bound2;
            $rightBound = $bound1;
        }

        if ($isIntersection) {
            $leftBracket = $closed ? '[' : '(';
            $rightBracket = $closed ? ']' : ')';
            $hpInterval = $leftBracket . $leftBound['display'] . ', ' . $rightBound['display'] . $rightBracket;
            $compSym = $closed ? '≤' : '<';
            $hpSet = '{x ∈ ℝ | ' . $leftBound['display'] . ' ' . $compSym . ' x ' . $compSym . ' ' . $rightBound['display'] . '}';

            $intervals = [
                [
                    'left' => $leftBound['value'],
                    'leftDisplay' => $leftBound['display'],
                    'leftDecimal' => $leftBound['decimal'],
                    'leftClosed' => $closed,
                    'right' => $rightBound['value'],
                    'rightDisplay' => $rightBound['display'],
                    'rightDecimal' => $rightBound['decimal'],
                    'rightClosed' => $closed,
                ],
            ];

            $steps[] = [
                'title' => 'Gabungkan Hasil dengan Irisan (∩)',
                'math' => '(x ' . $op1Sym . ' ' . $bound1['display'] . ') ∩ (x ' . $op2Sym . ' ' . $bound2['display'] . ')  ⟹  ' . $hpInterval,
                'detail' => 'Ambil daerah yang memenuhi kedua syarat sekaligus, sehingga terbentuk interval tertutup/terbuka di antara ' . $leftBound['display'] . ' dan ' . $rightBound['display'] . '.',
                'badge' => 'Irisan (∩)',
            ];
        } else {
            $leftCloseBracket = $closed ? ']' : ')';
            $rightOpenBracket = $closed ? '[' : '(';
            $hpInterval = '(-∞, ' . $leftBound['display'] . $leftCloseBracket . ' ∪ ' . $rightOpenBracket . $rightBound['display'] . ', ∞)';
            $leftComp = $closed ? '≤' : '<';
            $rightComp = $closed ? '≥' : '>';
            $hpSet = '{x ∈ ℝ | x ' . $leftComp . ' ' . $leftBound['display'] . ' atau x ' . $rightComp . ' ' . $rightBound['display'] . '}';

            $intervals = [
                [
                    'left' => null,
                    'leftDisplay' => '-∞',
                    'leftClosed' => false,
                    'right' => $leftBound['value'],
                    'rightDisplay' => $leftBound['display'],
                    'rightDecimal' => $leftBound['decimal'],
                    'rightClosed' => $closed,
                ],
                [
                    'left' => $rightBound['value'],
                    'leftDisplay' => $rightBound['display'],
                    'leftDecimal' => $rightBound['decimal'],
                    'leftClosed' => $closed,
                    'right' => null,
                    'rightDisplay' => '∞',
                    'rightClosed' => false,
                ],
            ];

            $steps[] = [
                'title' => 'Gabungkan Hasil dengan Gabungan (∪)',
                'math' => '(x ' . $op1Sym . ' ' . $bound1['display'] . ') ∪ (x ' . $op2Sym . ' ' . $bound2['display'] . ')  ⟹  ' . $hpInterval,
                'detail' => 'Ambil seluruh daerah yang memenuhi salah satu kasus, membentuk dua sinar terpisah ke kiri dan ke kanan.',
                'badge' => 'Gabungan (∪)',
            ];
        }

        return [
            'solution' => [
                'status' => $isIntersection ? 'interval' : 'union',
                'specialCase' => null,
                'intervalNotation' => $hpInterval,
                'setNotation' => $hpSet,
                'summary' => $isIntersection
                    ? 'Dua kasus digabung dengan irisan (∩), menghasilkan interval antara ' . $leftBound['display'] . ' dan ' . $rightBound['display'] . '.'
                    : 'Dua kasus digabung dengan gabungan (∪), menghasilkan dua daerah terpisah di luar [' . $leftBound['display'] . ', ' . $rightBound['display'] . '].',
                'intervals' => $intervals,
                'criticalPoints' => [
                    [
                        'value' => $leftBound['value'],
                        'display' => $leftBound['display'],
                        'decimal' => $leftBound['decimal'],
                        'closed' => $closed,
                    ],
                    [
                        'value' => $rightBound['value'],
                        'display' => $rightBound['display'],
                        'decimal' => $rightBound['decimal'],
                        'closed' => $closed,
                    ],
                ],
                'combinationType' => $isIntersection ? 'intersection' : 'union',
            ],
            'cases' => [
                'combination' => $isIntersection ? 'intersection' : 'union',
                'combinationLabel' => $combineWord,
                'positive' => [
                    'label' => 'Kasus 1: ax + b',
                    'initial' => $lhsExpression . ' ' . $opSym . ' ' . $this->formatNumber($c),
                    'result' => 'x ' . $op1Sym . ' ' . $bound1['display'],
                    'flipped' => $flipped1,
                ],
                'negative' => [
                    'label' => 'Kasus 2: -(ax + b)',
                    'initial' => '-(' . $lhsExpression . ') ' . $opSym . ' ' . $this->formatNumber($c),
                    'expanded' => $negExpr . ' ' . $opSym . ' ' . $this->formatNumber($c),
                    'result' => 'x ' . $op2Sym . ' ' . $bound2['display'],
                    'flipped' => $flipped2,
                ],
            ],
            'steps' => $steps,
        ];
    }

    private function buildConstantOutcome(bool $isAllReal, array $steps, ?string $customSummary = null): array
    {
        if ($isAllReal) {
            return [
                'solution' => [
                    'status' => 'all_real',
                    'specialCase' => 'all_real',
                    'intervalNotation' => '(-∞, ∞)',
                    'setNotation' => 'ℝ (Seluruh Bilangan Real)',
                    'summary' => $customSummary ?? 'Seluruh bilangan real memenuhi pertidaksamaan ini.',
                    'intervals' => [
                        [
                            'left' => null,
                            'leftDisplay' => '-∞',
                            'leftClosed' => false,
                            'right' => null,
                            'rightDisplay' => '∞',
                            'rightClosed' => false,
                        ],
                    ],
                    'criticalPoints' => [],
                    'combinationType' => 'all_real',
                ],
                'cases' => null,
                'steps' => $steps,
            ];
        }

        return [
            'solution' => [
                'status' => 'empty',
                'specialCase' => 'empty',
                'intervalNotation' => '∅',
                'setNotation' => '∅ (Himpunan Kosong)',
                'summary' => $customSummary ?? 'Tidak ada bilangan real yang memenuhi pertidaksamaan ini.',
                'intervals' => [],
                'criticalPoints' => [],
                'combinationType' => 'empty',
            ],
            'cases' => null,
            'steps' => $steps,
        ];
    }

    public function compare(float $lhs, string $operator, float $rhs): bool
    {
        $lhs = $this->cleanZero($lhs);
        $rhs = $this->cleanZero($rhs);

        return match ($operator) {
            '<' => $lhs < $rhs - self::EPS,
            '<=' => $lhs <= $rhs + self::EPS,
            '>' => $lhs > $rhs + self::EPS,
            '>=' => $lhs >= $rhs - self::EPS,
            default => false,
        };
    }

    private function flipOperator(string $operator): string
    {
        return match ($operator) {
            '<' => '>',
            '<=' => '>=',
            '>' => '<',
            '>=' => '<=',
            default => $operator,
        };
    }

    public function operatorSymbol(string $operator): string
    {
        return match ($operator) {
            '<' => '<',
            '<=' => '≤',
            '>' => '>',
            '>=' => '≥',
            default => $operator,
        };
    }

    private function formatInequality(string $type, float $a, float $b, string $operator, float $c): string
    {
        $lhs = $this->formatLinearExpression($a, $b);
        $opSym = $this->operatorSymbol($operator);
        $cStr = $this->formatNumber($c);

        if ($type === 'absolute') {
            return "|{$lhs}| {$opSym} {$cStr}";
        }

        return "{$lhs} {$opSym} {$cStr}";
    }

    private function formatLinearExpression(float $a, float $b): string
    {
        if (abs($a) < self::EPS) {
            return $this->formatNumber($b);
        }

        $ax = $this->formatAx($a);

        if (abs($b) < self::EPS) {
            return $ax;
        }

        if ($b > 0) {
            return $ax . ' + ' . $this->formatNumber($b);
        }

        return $ax . ' - ' . $this->formatNumber(abs($b));
    }

    private function formatAx(float $a): string
    {
        if (abs($a) < self::EPS) {
            return '0';
        }
        if (abs($a - 1.0) < self::EPS) {
            return 'x';
        }
        if (abs($a + 1.0) < self::EPS) {
            return '-x';
        }

        return $this->formatNumber($a) . 'x';
    }

    private function formatFractionDivision(float $num, float $den, string $resultDisplay): string
    {
        return $this->formatNumber($num) . ' / ' . $this->formatNumber($den) . '  ⟹  ' . $resultDisplay;
    }

    /**
     * Convert a/b into exact integer or simplified fraction string + numeric value.
     */
    private function exactDivision(float $num, float $den): array
    {
        $value = $this->cleanZero($num / $den);
        $decimal = round($value, 4);

        if (abs($value - round($value)) < 1e-9) {
            $intVal = (int) round($value);
            return [
                'value' => (float) $intVal,
                'display' => (string) $intVal,
                'decimal' => (float) $intVal,
            ];
        }

        // Attempt exact decimal-to-integer scaling up to 10^6
        $scale = 1000000;
        $numInt = (int) round($num * $scale);
        $denInt = (int) round($den * $scale);

        if ($denInt !== 0) {
            if ($denInt < 0) {
                $numInt = -$numInt;
                $denInt = -$denInt;
            }
            $g = $this->gcd(abs($numInt), abs($denInt));
            $p = intdiv($numInt, $g);
            $q = intdiv($denInt, $g);

            if ($q === 1) {
                return [
                    'value' => (float) $p,
                    'display' => (string) $p,
                    'decimal' => (float) $p,
                ];
            }

            if ($q <= 10000) {
                return [
                    'value' => $value,
                    'display' => "{$p}/{$q}",
                    'decimal' => $decimal,
                ];
            }
        }

        return [
            'value' => $value,
            'display' => $this->formatNumber($decimal),
            'decimal' => $decimal,
        ];
    }

    private function gcd(int $a, int $b): int
    {
        while ($b !== 0) {
            $t = $a % $b;
            $a = $b;
            $b = $t;
        }

        return max(1, $a);
    }

    public function formatNumber(float $n): string
    {
        $n = $this->cleanZero($n);
        if (abs($n - round($n)) < 1e-9) {
            return (string) (int) round($n);
        }

        return rtrim(rtrim(number_format($n, 4, '.', ''), '0'), '.');
    }

    private function cleanZero(float $n): float
    {
        return abs($n) < self::EPS ? 0.0 : $n;
    }
}
