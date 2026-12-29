<?php

namespace App\Models;

use App\Enums\OperationType;
use App\Enums\QuestionSource;
use Database\Factories\TopicFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['title', 'operation_type', 'year_level', 'question_source', 'min_value', 'max_value', 'is_active'])]
class Topic extends Model
{
    /** @use HasFactory<TopicFactory> */
    use HasFactory;

    protected $attributes = ['question_source' => 'rawak'];

    protected function casts(): array
    {
        return [
            'question_source' => QuestionSource::class,
            'operation_type' => OperationType::class,
            'year_level' => 'integer',
            'min_value' => 'integer',
            'max_value' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function customQuestions(): HasMany
    {
        return $this->hasMany(CustomQuestion::class)->orderBy('position');
    }

    public function quizSessions(): HasMany
    {
        return $this->hasMany(QuizSession::class);
    }

    public function usesCustomQuestions(): bool
    {
        return $this->question_source === QuestionSource::Sendiri;
    }
}
