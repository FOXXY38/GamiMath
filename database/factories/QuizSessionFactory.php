<?php

namespace Database\Factories;

use App\Models\QuizSession;
use App\Models\Topic;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<QuizSession> */
class QuizSessionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'topic_id' => Topic::factory(),
            'completed_at' => now(),
            ...self::scored(8),
        ];
    }

    public function score(int $correct): static
    {
        return $this->state(self::scored($correct));
    }

    /** @return array{total_questions: int, correct_count: int, score_percentage: int, xp_earned: int} */
    private static function scored(int $correct): array
    {
        return ['total_questions' => 10, 'correct_count' => $correct, 'score_percentage' => $correct * 10, 'xp_earned' => $correct * 10];
    }
}
