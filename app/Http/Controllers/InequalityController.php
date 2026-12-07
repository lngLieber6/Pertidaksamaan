<?php

namespace App\Http\Controllers;

use App\Models\InequalityHistory;
use App\Services\InequalitySolver;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use InvalidArgumentException;

class InequalityController extends Controller
{
    public function __construct(
        private readonly InequalitySolver $solver
    ) {}

    public function index(Request $request): View
    {
        $initialResult = $this->solver->solve('absolute', 2, 1, '>=', 5);
        $user = $request->user();
        $histories = ($user !== null && $user->hasVerifiedEmail())
            ? $this->fetchHistories($user->id)
            : [];

        return view('inequality', [
            'initialResult' => $initialResult,
            'initialHistories' => $histories,
        ]);
    }

    public function solve(Request $request): JsonResponse
    {
        try {
            if ($request->filled('expression') && $request->input('mode') === 'general') {
                $expr = (string) $request->input('expression');
                $result = $this->solver->solveExpression($expr);
            } elseif ($request->filled('expression') && ! $request->has('a')) {
                $expr = (string) $request->input('expression');
                $result = $this->solver->solveExpression($expr);
            } else {
                $validated = $request->validate([
                    'type' => ['required', 'in:linear,absolute'],
                    'a' => ['required', 'numeric'],
                    'b' => ['required', 'numeric'],
                    'operator' => ['required', 'in:<,<=,>,>='],
                    'c' => ['required', 'numeric'],
                ]);

                $result = $this->solver->solve(
                    $validated['type'],
                    (float) $validated['a'],
                    (float) $validated['b'],
                    $validated['operator'],
                    (float) $validated['c']
                );
            }

            if ($request->filled('testX') && is_numeric($request->input('testX'))) {
                $x = (float) $request->input('testX');
                $input = $result['input'];

                if (($input['mode'] ?? 'structured') === 'general') {
                    $eval = $this->solver->evaluateExpressionAt($input['rawExpression'], $x);
                    $result['pointCheck'] = [
                        'x' => $x,
                        'xDisplay' => $this->solver->formatNumber($x),
                        'lhsValue' => $eval['lhsValue'],
                        'lhsDisplay' => $eval['defined'] ? $this->solver->formatNumber($eval['lhsValue']) : 'Tak Terdefinisi',
                        'rhsValue' => $eval['rhsValue'],
                        'cDisplay' => $eval['defined'] ? $this->solver->formatNumber($eval['rhsValue']) : '-',
                        'satisfied' => $eval['satisfied'],
                    ];
                } else {
                    $rawLinear = $input['a'] * $x + $input['b'];
                    $lhsValue = $input['type'] === 'absolute' ? abs($rawLinear) : $rawLinear;
                    $satisfied = $this->solver->compare($lhsValue, $input['operator'], $input['c']);

                    $result['pointCheck'] = [
                        'x' => $x,
                        'xDisplay' => $this->solver->formatNumber($x),
                        'lhsValue' => $lhsValue,
                        'lhsDisplay' => $this->solver->formatNumber($lhsValue),
                        'rhsValue' => $input['c'],
                        'cDisplay' => $this->solver->formatNumber($input['c']),
                        'satisfied' => $satisfied,
                    ];
                }
            }

            return response()->json([
                'ok' => true,
                'data' => $result,
            ]);
        } catch (InvalidArgumentException $e) {
            return response()->json([
                'ok' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    public function parse(Request $request): JsonResponse
    {
        $request->validate([
            'expression' => ['required', 'string', 'max:200'],
        ]);

        try {
            $result = $this->solver->solveExpression((string) $request->input('expression'));

            return response()->json([
                'ok' => true,
                'data' => $result,
            ]);
        } catch (InvalidArgumentException $e) {
            return response()->json([
                'ok' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    public function historiesIndex(Request $request): JsonResponse
    {
        return response()->json([
            'ok' => true,
            'histories' => $this->fetchHistories($request->user()->id),
        ]);
    }

    public function storeHistory(Request $request): JsonResponse
    {
        try {
            if ($request->filled('expression') && ($request->input('mode') === 'general' || ! $request->has('a'))) {
                $solved = $this->solver->solveExpression((string) $request->input('expression'));
            } else {
                $validated = $request->validate([
                    'type' => ['required', 'in:linear,absolute'],
                    'a' => ['required', 'numeric'],
                    'b' => ['required', 'numeric'],
                    'operator' => ['required', 'in:<,<=,>,>='],
                    'c' => ['required', 'numeric'],
                ]);

                $solved = $this->solver->solve(
                    $validated['type'],
                    (float) $validated['a'],
                    (float) $validated['b'],
                    $validated['operator'],
                    (float) $validated['c']
                );
            }
        } catch (InvalidArgumentException $e) {
            return response()->json([
                'ok' => false,
                'message' => $e->getMessage(),
            ], 422);
        }

        $userId = $request->user()->id;
        $input = $solved['input'];

        $history = InequalityHistory::create([
            'user_id' => $userId,
            'mode' => $input['mode'] ?? 'structured',
            'type' => $input['type'],
            'a' => $input['a'] ?? 1,
            'b' => $input['b'] ?? 0,
            'operator' => $input['operator'],
            'c' => $input['c'] ?? 0,
            'expression' => $input['expression'],
            'raw_expression' => $input['rawExpression'] ?? $input['expression'],
            'interval_notation' => $solved['solution']['intervalNotation'],
            'set_notation' => $solved['solution']['setNotation'],
            'special_case' => $solved['solution']['specialCase'],
        ]);

        return response()->json([
            'ok' => true,
            'history' => $this->formatHistory($history),
            'histories' => $this->fetchHistories($userId),
        ], 201);
    }

    public function destroyHistory(Request $request, InequalityHistory $history): JsonResponse
    {
        abort_if($history->user_id !== $request->user()->id, 403);

        $history->delete();

        return response()->json([
            'ok' => true,
            'histories' => $this->fetchHistories($request->user()->id),
        ]);
    }

    public function clearHistories(Request $request): JsonResponse
    {
        $userId = $request->user()->id;
        InequalityHistory::where('user_id', $userId)->delete();

        return response()->json([
            'ok' => true,
            'histories' => [],
        ]);
    }

    private function fetchHistories(int $userId): array
    {
        return InequalityHistory::where('user_id', $userId)
            ->latest('id')
            ->take(50)
            ->get()
            ->map(fn (InequalityHistory $h) => $this->formatHistory($h))
            ->all();
    }

    private function formatHistory(InequalityHistory $h): array
    {
        return [
            'id' => $h->id,
            'mode' => $h->mode ?? 'structured',
            'type' => $h->type,
            'expression' => $h->expression,
            'rawExpression' => $h->raw_expression ?? $h->expression,
            'intervalNotation' => $h->interval_notation,
            'setNotation' => $h->set_notation,
            'specialCase' => $h->special_case,
            'params' => [
                'mode' => $h->mode ?? 'structured',
                'expression' => $h->raw_expression ?? $h->expression,
                'type' => $h->type,
                'a' => $h->a,
                'b' => $h->b,
                'operator' => $h->operator,
                'c' => $h->c,
            ],
            'createdAt' => $h->created_at?->format('H:i · d/m/Y'),
        ];
    }
}
