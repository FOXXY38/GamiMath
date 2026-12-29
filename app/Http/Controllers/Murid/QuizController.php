<?php

namespace App\Http\Controllers\Murid;

use App\Enums\OperationType;
use App\Http\Controllers\Controller;
use App\Models\Badge;
use App\Models\QuizSession;
use App\Models\Topic;
use App\Services\LevelSystem;
use App\Services\MathQuestionGenerator;
use App\Services\RewardService;
use App\Services\StandardForm;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Sesi yang sedang berjalan disimpan dalam sesi Laravel, dan direkodkan dalam
 * pangkalan data apabila tamat. Jawapan betul hanya dihantar ke pelayar
 * selepas murid menjawab.
 */
class QuizController extends Controller
{
    private const KEY = 'latihan';

    public function __construct(
        private MathQuestionGenerator $generator,
        private StandardForm $form,
        private RewardService $rewards,
    ) {}

    public function home(Request $request, LevelSystem $levels): View
    {
        $user = $request->user();

        return view('murid.home', [
            'user' => $user,
            'level' => $levels->progress($user->xp_points),
            'today' => $user->quizSessions()->where('completed_at', '>=', today())->count(),
            'goal' => config('gamimath.xp.daily_goal'),
            'badges' => $user->badges()->orderByDesc('awarded_at')->orderByDesc('badges.id')->limit(3)->get(),
        ]);
    }

    public function topics(Request $request, OperationType $operation): View
    {
        $year = in_array($request->integer('tahun'), [1, 2, 3], true)
            ? $request->integer('tahun')
            : $request->user()->year_level;

        return view('murid.topics', [
            'operation' => $operation,
            'year' => $year,
            'best' => $request->user()->quizSessions()
                ->selectRaw('topic_id, max(score_percentage) as best')->groupBy('topic_id')->pluck('best', 'topic_id'),
            'topics' => Topic::where('operation_type', $operation)
                ->where('year_level', $year)
                ->where('is_active', true)
                ->orderBy('max_value')->orderBy('title')
                ->get(),
        ]);
    }

    public function start(Request $request, Topic $topic): RedirectResponse
    {
        if (! $topic->is_active || ($topic->usesCustomQuestions() && $topic->customQuestions->isEmpty())) {
            return redirect()->route('murid.topics', $topic->operation_type)
                ->with('ralat', 'Topik itu sudah ditutup. Pilih topik lain.');
        }

        $request->session()->put(self::KEY, [
            'id' => Str::random(16),
            'topic_id' => $topic->id,
            'title' => $topic->title,
            'operation' => $topic->operation_type->value,
            'year' => $topic->year_level,
            'questions' => $this->generator->questionsFor($topic),
            'answers' => [],
        ]);

        return redirect()->route('murid.quiz.show');
    }

    public function show(Request $request): View|RedirectResponse
    {
        $quiz = $request->session()->get(self::KEY);

        if (! $quiz) {
            return redirect()->route('murid.home');
        }

        if ($this->isFinished($quiz)) {
            return redirect()->route('murid.quiz.result');
        }

        return view('murid.quiz', [
            'quiz' => $quiz,
            'operation' => OperationType::from($quiz['operation']),
            'index' => count($quiz['answers']),
            'question' => $this->form->question($quiz['questions'][count($quiz['answers'])]),
            'xp' => $this->xpSoFar($quiz),
            'streak' => $this->streak($quiz),
        ]);
    }

    public function answer(Request $request): JsonResponse
    {
        $data = $request->validate([
            'quiz' => ['required', 'string'],
            'index' => ['required', 'integer'],
            'answer' => ['required', 'integer', 'between:0,999999'],
        ]);

        $quiz = $request->session()->get(self::KEY);

        // Klik dua kali atau tab lama: minta pelayar memuatkan semula keadaan semasa.
        if (! $quiz || $quiz['id'] !== $data['quiz'] || $this->isFinished($quiz) || count($quiz['answers']) !== (int) $data['index']) {
            return response()->json(['message' => 'Soalan ini sudah dijawab.'], 409);
        }

        $question = $quiz['questions'][$data['index']];
        $correct = $this->generator->validateAnswer($question, (int) $data['answer']);

        $quiz['answers'][] = ['given' => (int) $data['answer'], 'correct' => $correct];
        if ($this->isFinished($quiz)) {
            $quiz['reward'] = $this->rewards->complete($request->user(), $quiz);
        }

        $request->session()->put(self::KEY, $quiz);
        $next = count($quiz['answers']);

        return response()->json([
            'correct' => $correct,
            'expression' => $question['expression'],
            'correct_answer' => $question['answer'],
            'given' => (int) $data['answer'],
            'solution' => $this->form->solution($question['expression']),
            'streak' => $this->streak($quiz),
            'xp' => $this->xpSoFar($quiz),
            'next' => $this->isFinished($quiz) ? null : ['index' => $next, ...$this->form->question($quiz['questions'][$next])],
        ]);
    }

    public function result(Request $request, LevelSystem $levels): View|RedirectResponse
    {
        $quiz = $request->session()->get(self::KEY);

        if (! $quiz) {
            return redirect()->route('murid.home');
        }

        if (! $this->isFinished($quiz)) {
            return redirect()->route('murid.quiz.show');
        }

        $total = count($quiz['questions']);
        $score = count(array_filter($quiz['answers'], fn (array $answer) => $answer['correct']));

        return view('murid.result', [
            'quiz' => $quiz,
            'operation' => OperationType::from($quiz['operation']),
            'score' => $score,
            'total' => $total,
            'stars' => QuizSession::starsFor($score / $total * 100),
            'reward' => $quiz['reward'] ?? null,
            'newBadges' => Badge::findMany($quiz['reward']['badges'] ?? []),
            'level' => $levels->progress($request->user()->xp_points),
            'canReplay' => Topic::whereKey($quiz['topic_id'])->where('is_active', true)->exists(),
        ]);
    }

    private function isFinished(array $quiz): bool
    {
        return count($quiz['answers']) >= count($quiz['questions']);
    }

    /** XP daripada jawapan betul setakat ini, sebelum bonus. */
    private function xpSoFar(array $quiz): int
    {
        return config('gamimath.xp.per_correct') * count(array_filter($quiz['answers'], fn (array $answer) => $answer['correct']));
    }

    /** Bilangan jawapan betul berturut-turut sehingga sekarang. */
    private function streak(array $quiz): int
    {
        $streak = 0;
        foreach (array_reverse($quiz['answers']) as $answer) {
            if (! $answer['correct']) {
                break;
            }
            $streak++;
        }

        return $streak;
    }
}
