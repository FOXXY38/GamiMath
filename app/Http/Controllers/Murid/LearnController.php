<?php

namespace App\Http\Controllers\Murid;

use App\Enums\OperationType;
use App\Http\Controllers\Controller;
use App\Services\MathQuestionGenerator;
use App\Services\StandardForm;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Belajar bentuk lazim langkah demi langkah. Tiada markah, jadi penyelesaian boleh dihantar terus. */
class LearnController extends Controller
{
    public function __construct(private MathQuestionGenerator $generator, private StandardForm $form) {}

    public function show(Request $request, OperationType $operation): View
    {
        $year = $this->year($request);

        return view('murid.learn', [
            'operation' => $operation,
            'year' => $year,
            'lesson' => $this->lesson($operation, $year),
        ]);
    }

    public function question(Request $request, OperationType $operation): JsonResponse
    {
        return response()->json($this->lesson($operation, $this->year($request)));
    }

    private function year(Request $request): int
    {
        return in_array($request->integer('tahun'), [1, 2, 3], true) ? $request->integer('tahun') : $request->user()->year_level;
    }

    private function lesson(OperationType $operation, int $year): array
    {
        [$min, $max] = config('gamimath.presets.'.($operation->isTimesTable() ? 'sifir' : 'jumlah'))[$year]['Mudah'];
        $question = $this->generator->generateSingleQuestion($operation, $min, $max);

        return [
            'question' => $this->form->question($question),
            'answer' => $question['answer'],
            'solution' => $this->form->solution($question['expression']),
        ];
    }
}
