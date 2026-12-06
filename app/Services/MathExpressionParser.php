<?php

namespace App\Services;

use InvalidArgumentException;

/**
 * Recursive-descent parser & evaluator for mathematical expressions in x.
 * Supports nested/multiple |...|, powers (^, ², ³), fractions (/), sqrt(), abs(),
 * parentheses, and implicit multiplication (e.g. 2x, 3|x|, 2(x+1), x^2).
 */
class MathExpressionParser
{
    private array $tokens = [];
    private int $pos = 0;

    public function parse(string $raw): array
    {
        $normalized = $this->preprocess($raw);
        $this->tokens = $this->tokenize($normalized);
        $this->pos = 0;

        if (empty($this->tokens)) {
            throw new InvalidArgumentException('Ekspresi matematika tidak boleh kosong.');
        }

        $ast = $this->parseAddSub();

        if ($this->pos < count($this->tokens)) {
            $unexpected = $this->tokens[$this->pos]['value'];
            throw new InvalidArgumentException("Sintaks tidak dikenali di dekat '{$unexpected}'.");
        }

        return $ast;
    }

    /**
     * Evaluate AST at x. Returns ['value' => float, 'defined' => bool].
     */
    public function evaluate(array $node, float $x): array
    {
        return match ($node['kind']) {
            'number' => ['value' => (float) $node['value'], 'defined' => true],
            'var' => ['value' => $x, 'defined' => true],
            'neg' => (function () use ($node, $x) {
                $inner = $this->evaluate($node['arg'], $x);
                return $inner['defined']
                    ? ['value' => -$inner['value'], 'defined' => true]
                    : ['value' => NAN, 'defined' => false];
            })(),
            'func' => $this->evalFunc($node['name'], $node['arg'], $x),
            'binop' => $this->evalBinop($node['op'], $node['left'], $node['right'], $x),
            default => ['value' => NAN, 'defined' => false],
        };
    }

    /**
     * Collect AST subtrees inside abs(...) and sqrt(...) and denominators for critical point analysis.
     */
    public function collectFeatures(array $node, array &$absArgs, array &$sqrtArgs, array &$denominators): void
    {
        switch ($node['kind']) {
            case 'neg':
                $this->collectFeatures($node['arg'], $absArgs, $sqrtArgs, $denominators);
                break;
            case 'func':
                $this->collectFeatures($node['arg'], $absArgs, $sqrtArgs, $denominators);
                if ($node['name'] === 'abs') {
                    $absArgs[] = $node['arg'];
                } elseif ($node['name'] === 'sqrt') {
                    $sqrtArgs[] = $node['arg'];
                }
                break;
            case 'binop':
                $this->collectFeatures($node['left'], $absArgs, $sqrtArgs, $denominators);
                $this->collectFeatures($node['right'], $absArgs, $sqrtArgs, $denominators);
                if ($node['op'] === '/') {
                    $denominators[] = $node['right'];
                }
                break;
        }
    }

    public function hasVariable(array $node): bool
    {
        return match ($node['kind']) {
            'var' => true,
            'number' => false,
            'neg', 'func' => $this->hasVariable($node['arg']),
            'binop' => $this->hasVariable($node['left']) || $this->hasVariable($node['right']),
            default => false,
        };
    }

    private function evalFunc(string $name, array $argNode, float $x): array
    {
        $arg = $this->evaluate($argNode, $x);
        if (! $arg['defined'] || ! is_finite($arg['value'])) {
            return ['value' => NAN, 'defined' => false];
        }

        if ($name === 'abs') {
            return ['value' => abs($arg['value']), 'defined' => true];
        }

        if ($name === 'sqrt') {
            if ($arg['value'] < -1e-11) {
                return ['value' => NAN, 'defined' => false];
            }
            return ['value' => sqrt(max(0.0, $arg['value'])), 'defined' => true];
        }

        return ['value' => NAN, 'defined' => false];
    }

    private function evalBinop(string $op, array $leftNode, array $rightNode, float $x): array
    {
        $left = $this->evaluate($leftNode, $x);
        if (! $left['defined'] || ! is_finite($left['value'])) {
            return ['value' => NAN, 'defined' => false];
        }

        $right = $this->evaluate($rightNode, $x);
        if (! $right['defined'] || ! is_finite($right['value'])) {
            return ['value' => NAN, 'defined' => false];
        }

        $l = $left['value'];
        $r = $right['value'];

        switch ($op) {
            case '+':
                return ['value' => $l + $r, 'defined' => true];
            case '-':
                return ['value' => $l - $r, 'defined' => true];
            case '*':
                return ['value' => $l * $r, 'defined' => true];
            case '/':
                if (abs($r) < 1e-12) {
                    return ['value' => NAN, 'defined' => false];
                }
                return ['value' => $l / $r, 'defined' => true];
            case '^':
                if ($l < 0 && abs($r - round($r)) > 1e-9) {
                    return ['value' => NAN, 'defined' => false];
                }
                if (abs($l) < 1e-12 && $r < 0) {
                    return ['value' => NAN, 'defined' => false];
                }
                $val = pow($l, $r);
                return is_finite($val)
                    ? ['value' => $val, 'defined' => true]
                    : ['value' => NAN, 'defined' => false];
            default:
                return ['value' => NAN, 'defined' => false];
        }
    }

    /**
     * Normalize Unicode math symbols and convert nested |...| bars into abs(...).
     */
    public function preprocess(string $raw): string
    {
        $s = str_replace(
            ['−', '–', '×', '·', '÷', '²', '³', '√', ' ', "\t", "\n", "\r"],
            ['-', '-', '*', '*', '/', '^2', '^3', 'sqrt', '', '', '', ''],
            trim($raw)
        );
        $s = strtolower($s);

        if ($s === '') {
            throw new InvalidArgumentException('Ekspresi tidak boleh kosong.');
        }

        // Convert nested |...| bars to abs(...) using context-aware stack
        $out = '';
        $absDepth = 0;
        $prevKind = 'start'; // start, op, lparen, abs_open, operand, rparen, abs_close
        $len = strlen($s);

        for ($i = 0; $i < $len; $i++) {
            $ch = $s[$i];

            if ($ch === '|') {
                $canClose = $absDepth > 0 && in_array($prevKind, ['operand', 'rparen', 'abs_close'], true);
                if ($canClose) {
                    $out .= ')';
                    $absDepth--;
                    $prevKind = 'abs_close';
                } else {
                    if (in_array($prevKind, ['operand', 'rparen', 'abs_close'], true)) {
                        $out .= '*';
                    }
                    $out .= 'abs(';
                    $absDepth++;
                    $prevKind = 'abs_open';
                }
                continue;
            }

            $out .= $ch;

            if ($ch === '(') {
                $prevKind = 'lparen';
            } elseif ($ch === ')') {
                $prevKind = 'rparen';
            } elseif (in_array($ch, ['+', '-', '*', '/', '^'], true)) {
                $prevKind = 'op';
            } elseif (ctype_digit($ch) || $ch === '.' || $ch === 'x') {
                $prevKind = 'operand';
            } elseif (ctype_alpha($ch)) {
                // part of function name like abs / sqrt
                $prevKind = 'func_char';
            }
        }

        if ($absDepth !== 0) {
            throw new InvalidArgumentException('Tanda kurung mutlak |...| tidak berpasangan.');
        }

        return $out;
    }

    private function tokenize(string $s): array
    {
        $rawTokens = [];
        $len = strlen($s);
        $i = 0;

        while ($i < $len) {
            $ch = $s[$i];

            if (ctype_digit($ch) || $ch === '.') {
                $start = $i;
                $dotCount = 0;
                while ($i < $len && (ctype_digit($s[$i]) || $s[$i] === '.')) {
                    if ($s[$i] === '.') {
                        $dotCount++;
                        if ($dotCount > 1) {
                            throw new InvalidArgumentException('Format angka desimal tidak valid.');
                        }
                    }
                    $i++;
                }
                $rawTokens[] = ['type' => 'number', 'value' => substr($s, $start, $i - $start)];
                continue;
            }

            if (ctype_alpha($ch)) {
                $start = $i;
                while ($i < $len && ctype_alpha($s[$i])) {
                    $i++;
                }
                $ident = substr($s, $start, $i - $start);

                if ($ident === 'x') {
                    $rawTokens[] = ['type' => 'var', 'value' => 'x'];
                } elseif (in_array($ident, ['abs', 'sqrt'], true)) {
                    $rawTokens[] = ['type' => 'func', 'value' => $ident];
                } elseif (str_ends_with($ident, 'x') && in_array(substr($ident, 0, -1), ['abs', 'sqrt'], true)) {
                    throw new InvalidArgumentException("Gunakan tanda kurung untuk fungsi '{$ident}'.");
                } else {
                    throw new InvalidArgumentException("Variabel atau fungsi '{$ident}' tidak didukung. Gunakan variabel x, abs(), atau sqrt().");
                }
                continue;
            }

            if (in_array($ch, ['+', '-', '*', '/', '^'], true)) {
                $rawTokens[] = ['type' => 'op', 'value' => $ch];
                $i++;
                continue;
            }

            if ($ch === '(') {
                $rawTokens[] = ['type' => 'lparen', 'value' => '('];
                $i++;
                continue;
            }

            if ($ch === ')') {
                $rawTokens[] = ['type' => 'rparen', 'value' => ')'];
                $i++;
                continue;
            }

            throw new InvalidArgumentException("Karakter tidak dikenali: '{$ch}'.");
        }

        // Insert implicit multiplication: 2x, 2(, )x, )(, x(, 2func
        $tokens = [];
        $count = count($rawTokens);
        for ($j = 0; $j < $count; $j++) {
            $curr = $rawTokens[$j];
            if ($j > 0) {
                $prev = $rawTokens[$j - 1];
                $prevIsValue = in_array($prev['type'], ['number', 'var', 'rparen'], true);
                $currStartsValue = in_array($curr['type'], ['var', 'lparen', 'func'], true)
                    || ($prev['type'] === 'var' && $curr['type'] === 'number');
                if ($prevIsValue && $currStartsValue) {
                    $tokens[] = ['type' => 'op', 'value' => '*'];
                }
            }
            $tokens[] = $curr;
        }

        return $tokens;
    }

    private function peek(): ?array
    {
        return $this->tokens[$this->pos] ?? null;
    }

    private function consume(): array
    {
        return $this->tokens[$this->pos++];
    }

    private function parseAddSub(): array
    {
        $left = $this->parseMulDiv();

        while (($tok = $this->peek()) !== null && $tok['type'] === 'op' && in_array($tok['value'], ['+', '-'], true)) {
            $op = $this->consume()['value'];
            $right = $this->parseMulDiv();
            $left = ['kind' => 'binop', 'op' => $op, 'left' => $left, 'right' => $right];
        }

        return $left;
    }

    private function parseMulDiv(): array
    {
        $left = $this->parseUnary();

        while (($tok = $this->peek()) !== null && $tok['type'] === 'op' && in_array($tok['value'], ['*', '/'], true)) {
            $op = $this->consume()['value'];
            $right = $this->parseUnary();
            $left = ['kind' => 'binop', 'op' => $op, 'left' => $left, 'right' => $right];
        }

        return $left;
    }

    private function parseUnary(): array
    {
        $tok = $this->peek();
        if ($tok !== null && $tok['type'] === 'op' && in_array($tok['value'], ['+', '-'], true)) {
            $op = $this->consume()['value'];
            $arg = $this->parseUnary();
            return $op === '-' ? ['kind' => 'neg', 'arg' => $arg] : $arg;
        }

        return $this->parsePower();
    }

    private function parsePower(): array
    {
        $base = $this->parsePrimary();

        if (($tok = $this->peek()) !== null && $tok['type'] === 'op' && $tok['value'] === '^') {
            $this->consume();
            $exp = $this->parseUnary();
            return ['kind' => 'binop', 'op' => '^', 'left' => $base, 'right' => $exp];
        }

        return $base;
    }

    private function parsePrimary(): array
    {
        $tok = $this->peek();
        if ($tok === null) {
            throw new InvalidArgumentException('Ekspresi tidak lengkap.');
        }

        if ($tok['type'] === 'number') {
            $this->consume();
            return ['kind' => 'number', 'value' => (float) $tok['value']];
        }

        if ($tok['type'] === 'var') {
            $this->consume();
            return ['kind' => 'var'];
        }

        if ($tok['type'] === 'func') {
            $funcName = $this->consume()['value'];
            $next = $this->peek();
            if ($next === null || $next['type'] !== 'lparen') {
                throw new InvalidArgumentException("Fungsi {$funcName} harus diikuti tanda kurung (...).");
            }
            $this->consume(); // (
            $arg = $this->parseAddSub();
            $close = $this->peek();
            if ($close === null || $close['type'] !== 'rparen') {
                throw new InvalidArgumentException("Kurung tutup ')' hilang pada fungsi {$funcName}.");
            }
            $this->consume();
            return ['kind' => 'func', 'name' => $funcName, 'arg' => $arg];
        }

        if ($tok['type'] === 'lparen') {
            $this->consume();
            $expr = $this->parseAddSub();
            $close = $this->peek();
            if ($close === null || $close['type'] !== 'rparen') {
                throw new InvalidArgumentException("Kurung tutup ')' tidak ditemukan.");
            }
            $this->consume();
            return $expr;
        }

        throw new InvalidArgumentException("Token tidak valid: '{$tok['value']}'.");
    }
}
