<?php

namespace App\Services;

use App\Models\Badge;
use App\Models\Topic;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/** Merekodkan sesi yang tamat, kemudian memberi XP, tahap dan lencana. */
class RewardService
{
    public function __construct(private LevelSystem $levels) {}

    /**
     * @param  array{topic_id: int, questions: list<array>, answers: list<array>}  $quiz
     * @return array{xp: int, daily_bonus: int, level_up: bool, badges: list<int>}|null Null jika topik telah dipadam.
     */
    public function complete(User $user, array $quiz): ?array
    {
        return DB::transaction(function () use ($user, $quiz) {
            if (! Topic::whereKey($quiz['topic_id'])->sharedLock()->exists()) {
                return null;
            }

            // Kunci rekod murid supaya dua peranti tidak menulis ganti XP masing-masing.
            $murid = User::whereKey($user->id)->lockForUpdate()->sole();

            $total = count($quiz['questions']);
            $correct = count(array_filter($quiz['answers'], fn (array $answer) => $answer['correct']));
            $bonus = $this->dailyBonus($murid);
            $xp = $this->sessionXp($correct, $total) + $bonus;

            $session = $murid->quizSessions()->create([
                'topic_id' => $quiz['topic_id'],
                'total_questions' => $total,
                'correct_count' => $correct,
                'score_percentage' => round($correct / $total * 100, 2),
                'xp_earned' => $xp,
                'completed_at' => now(),
            ]);
            $session->attempts()->createMany(array_map(fn (array $question, array $answer) => [
                'question_expression' => $question['expression'],
                'correct_answer' => $question['answer'],
                'student_answer' => $answer['given'],
                'is_correct' => $answer['correct'],
            ], $quiz['questions'], $quiz['answers']));

            $before = $murid->current_level;
            $murid->xp_points += $xp;
            $murid->current_level = $this->levels->levelFor($murid->xp_points);
            $murid->save();
            $user->setRawAttributes($murid->getAttributes(), true);

            return [
                'xp' => $xp,
                'daily_bonus' => $bonus,
                'level_up' => $murid->current_level > $before,
                'badges' => $this->awardBadges($murid),
            ];
        });
    }

    private function sessionXp(int $correct, int $total): int
    {
        return $correct * config('gamimath.xp.per_correct')
            + ($correct === $total ? $total * config('gamimath.xp.perfect_per_question') : 0);
    }

    /** Diberi sekali sehari, pada sesi yang mencapai sasaran harian. */
    private function dailyBonus(User $murid): int
    {
        $doneToday = $murid->quizSessions()->where('completed_at', '>=', today())->count();

        return $doneToday + 1 === config('gamimath.xp.daily_goal') ? config('gamimath.xp.daily_bonus') : 0;
    }

    /** @return list<int> Lencana baharu sahaja. */
    private function awardBadges(User $murid): array
    {
        $xpByOperation = $this->xpByOperation($murid);

        $earned = Badge::whereNotIn('id', $murid->badges()->select('badges.id'))->get()
            ->filter(fn (Badge $badge) => $badge->xp_threshold <= ($badge->operation_type
                ? $xpByOperation[$badge->operation_type->value] ?? 0
                : $murid->xp_points));

        $murid->badges()->attach($earned->pluck('id'), ['awarded_at' => now()]);

        return $earned->pluck('id')->all();
    }

    /** @return array<string, int> */
    public function xpByOperation(User $murid): array
    {
        return $murid->quizSessions()->join('topics', 'topics.id', '=', 'quiz_sessions.topic_id')
            ->groupBy('topics.operation_type')
            ->selectRaw('topics.operation_type as operation, sum(xp_earned) as xp')
            ->pluck('xp', 'operation')->map(fn ($xp) => (int) $xp)->all();
    }
}
