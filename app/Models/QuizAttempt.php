<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['question_expression', 'correct_answer', 'student_answer', 'is_correct'])]
class QuizAttempt extends Model
{
    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'correct_answer' => 'integer',
            'student_answer' => 'integer',
            'is_correct' => 'boolean',
        ];
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(QuizSession::class, 'session_id');
    }
}
