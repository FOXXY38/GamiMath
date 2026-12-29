<?php

namespace App\Http\Controllers\Murid;

use App\Enums\OperationType;
use App\Http\Controllers\Controller;
use App\Services\MathQuestionGenerator;
use App\Services\StandardForm;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Latihan Bebas: pemanasan badan tanpa had masa dan tanpa markah.
 *
 * Sesi hanya mengingati soalan semasa. Betul atau salah sengaja tidak disimpan
 * di mana-mana, termasuk dalam sesi.
 */
class FreePracticeController extends Controller
{
    private const KEY = 'latihan_bebas';

    private const MIXED = 'campuran';

    public function __construct(private MathQuestionGenerator $generator, private StandardForm $form) {}

    public function menu(Request $request): View
    {
        return view('murid.free-practice.menu', [
            'year' => $request->session()->get(self::KEY.'.year', $request->user()->year_level),
        ]);
    }

    public function start(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'year_level' => ['required', 'integer', 'between:1,3'],
            'mode' => ['required', Rule::in([self::MIXED, ...array_column(OperationType::cases(), 'value')])],
        ]);

        $request->session()->put(self::KEY, $this->withNewQuestion([
            'id' => Str::random(16),
            'mode' => $data['mode'],
            'year' => (int) $data['year_level'],
            'index' => 0,
            'question' => null,
        ]));

        return redirect()->route('murid.free.show');
    }

    public function show(Request $request): View|RedirectResponse
    {
        $practice = $request->session()->get(self::KEY);

        return $practice
            ? view('murid.free-practice.show', [
                'practice' => $practice,
                'operation' => OperationType::from($practice['operation']),
                'question' => $this->form->question($practice['question']),
            ])
            : redirect()->route('murid.free.menu');
    }

    public function answer(Request $request): JsonResponse
    {
        $data = $request->validate([
            'quiz' => ['required', 'string'],
            'index' => ['required', 'integer'],
            'answer' => ['required', 'integer', 'between:0,999999'],
        ]);

        $practice = $request->session()->get(self::KEY);

        // Klik dua kali atau tab lama: minta pelayar memuatkan semula soalan semasa.
        if (! $practice || $practice['id'] !== $data['quiz'] || $practice['index'] !== (int) $data['index']) {
            return response()->json(['message' => 'Soalan ini sudah dijawab.'], 409);
        }

        $question = $practice['question'];
        $practice['index']++;
        $practice = $this->withNewQuestion($practice);
        $request->session()->put(self::KEY, $practice);

        return response()->json([
            'correct' => $this->generator->validateAnswer($question, (int) $data['answer']),
            'expression' => $question['expression'],
            'correct_answer' => $question['answer'],
            'given' => (int) $data['answer'],
            'solution' => $this->form->solution($question['expression']),
            'next' => ['index' => $practice['index'], ...$this->form->question($practice['question'])],
        ]);
    }

    /** Menggunakan julat "Mudah" bagi tahun murid, dan tidak mengulang soalan yang baru dijawab. */
    private function withNewQuestion(array $practice): array
    {
        $previous = $practice['question']['expression'] ?? null;

        $operation = $practice['mode'] === self::MIXED
            ? OperationType::cases()[array_rand(OperationType::cases())]
            : OperationType::from($practice['mode']);

        $family = $operation->isTimesTable() ? 'sifir' : 'jumlah';
        [$min, $max] = config("gamimath.presets.{$family}")[$practice['year']]['Mudah'];

        do {
            $question = $this->generator->generateSingleQuestion($operation, $min, $max);
        } while ($question['expression'] === $previous);

        return [
            ...$practice,
            'operation' => $operation->value,
            'question' => $this->generator->withBubbles($question, $practice['index']),
        ];
    }
}
