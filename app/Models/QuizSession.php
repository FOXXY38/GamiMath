<?php

namespace App\Models;

use Database\Factories\QuizSessionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['topic_id', 'total_questions', 'correct_count', 'score_percentage', 'xp_earned', 'completed_at'])]
class QuizSession extends Model
{
    /** @use HasFactory<QuizSessionFactory> */
    use HasFactory;

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'total_questions' => 'integer',
            'correct_count' => 'integer',
            'score_percentage' => 'float',
            'xp_earned' => 'integer',
            'completed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function topic(): BelongsTo
    {
        return $this->belongsTo(Topic::class);
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(QuizAttempt::class, 'session_id');
    }

    /** Sekurang-kurangnya satu bintang kerana menamatkan sesi. */
    public static function starsFor(float $percentage): int
    {
        return match (true) {
            $percentage >= 80 => 3,
            $percentage >= 50 => 2,
            default => 1,
        };
    }
}
