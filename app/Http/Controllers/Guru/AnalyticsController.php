<?php

namespace App\Http\Controllers\Guru;

use App\Enums\OperationType;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\QuizSession;
use App\Models\User;
use App\Services\LevelSystem;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/** Prestasi murid mengikut individu, kelas dan operasi. Latihan Bebas tidak direkodkan, jadi tidak dikira. */
class AnalyticsController extends Controller
{
    public function index(Request $request): View
    {
        $year = in_array($request->integer('tahun'), [1, 2, 3], true) ? $request->integer('tahun') : null;
        $classes = $this->students($year)->whereNotNull('class_name')->distinct()->orderBy('class_name')->pluck('class_name');
        $class = $classes->contains($request->query('kelas')) ? $request->query('kelas') : null;

        $students = $this->students($year, $class)->orderBy('name')->get();
        $totals = $this->totals($students->modelKeys());

        return view('guru.analytics.index', [
            'year' => $year,
            'class' => $class,
            'classes' => $classes,
            'operations' => $this->byOperation($totals),
            'accuracy' => $this->accuracy($totals),
            'sessionCount' => $totals->sum('sessions'),
            'activeCount' => $totals->pluck('user_id')->unique()->count(),
            'rows' => $students->map(fn (User $student) => [
                'user' => $student,
                'sessions' => $totals->where('user_id', $student->id)->sum('sessions'),
                'accuracy' => $this->accuracy($totals->where('user_id', $student->id)),
                'operations' => $this->byOperation($totals->where('user_id', $student->id)),
            ]),
            'recent' => QuizSession::with(['user', 'topic'])->whereIn('user_id', $students->modelKeys())
                ->latest('completed_at')->latest('id')->limit(15)->get(),
        ]);
    }

    public function show(User $user, LevelSystem $levels): View
    {
        abort_if($user->isGuru(), 404);

        $totals = $this->totals([$user->id]);

        return view('guru.analytics.show', [
            'student' => $user,
            'level' => $levels->progress($user->xp_points),
            'badgeCount' => $user->badges()->count(),
            'operations' => $this->byOperation($totals),
            'accuracy' => $this->accuracy($totals),
            'sessionCount' => $totals->sum('sessions'),
            'sessions' => $user->quizSessions()->with(['topic', 'attempts'])
                ->latest('completed_at')->latest('id')->limit(20)->get(),
        ]);
    }

    private function students(?int $year, ?string $class = null): Builder
    {
        return User::where('role', Role::Murid)
            ->when($year, fn (Builder $query) => $query->where('year_level', $year))
            ->when($class, fn (Builder $query) => $query->where('class_name', $class));
    }

    /** Jumlah bagi setiap murid dan operasi. */
    private function totals(array $userIds): Collection
    {
        return QuizSession::whereIn('user_id', $userIds)
            ->join('topics', 'topics.id', '=', 'quiz_sessions.topic_id')
            ->groupBy('user_id', 'operation_type')
            ->selectRaw('user_id, operation_type, count(*) as sessions, sum(correct_count) as correct, sum(total_questions) as answered')
            ->toBase()->get();
    }

    /** Peratus jawapan betul, atau null jika belum ada jawapan. */
    private function accuracy(Collection $totals): ?int
    {
        $answered = $totals->sum('answered');

        return $answered ? (int) round($totals->sum('correct') / $answered * 100) : null;
    }

    /** @return array<string, array{operation: OperationType, accuracy: int|null, correct: int, answered: int}> */
    private function byOperation(Collection $totals): array
    {
        $result = [];
        foreach (OperationType::cases() as $operation) {
            $matching = $totals->where('operation_type', $operation->value);
            $result[$operation->value] = [
                'operation' => $operation,
                'accuracy' => $this->accuracy($matching),
                'correct' => (int) $matching->sum('correct'),
                'answered' => (int) $matching->sum('answered'),
            ];
        }

        return $result;
    }
}
