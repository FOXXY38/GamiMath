<?php

namespace App\Http\Requests;

use App\Enums\OperationType;
use App\Enums\QuestionSource;
use App\Services\MathQuestionGenerator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class TopicRequest extends PreviewTopicRequest
{
    /** Baris kosong dalam borang soalan sendiri diabaikan. */
    protected function prepareForValidation(): void
    {
        $this->mergeIfMissing(['question_source' => QuestionSource::Rawak->value]);

        if ($this->isCustom() && is_array($this->input('questions'))) {
            $this->merge(['questions' => array_values(array_filter(
                $this->input('questions'),
                fn ($row) => ! is_array($row) || filled($row['left'] ?? null) || filled($row['right'] ?? null),
            ))]);
        }
    }

    public function rules(): array
    {
        $shared = [
            'title' => ['required', 'string', 'max:100'],
            'is_active' => ['required', 'boolean'],
            'question_source' => ['required', Rule::enum(QuestionSource::class)],
        ];

        if (! $this->isCustom()) {
            return [...$shared, ...parent::rules()];
        }

        return [
            ...$shared,
            'operation_type' => ['required', Rule::enum(OperationType::class)],
            'year_level' => ['required', 'integer', 'between:1,3'],
            'questions' => ['required', 'array', 'min:1', 'max:'.config('gamimath.custom_questions_max')],
            'questions.*.left' => ['required', 'integer', 'between:0,10000'],
            'questions.*.right' => ['required', 'integer', 'between:0,10000'],
        ];
    }

    public function after(MathQuestionGenerator $generator): array
    {
        return [
            $this->rejectChangeAfterAnswered(...),
            ...($this->isCustom() ? [$this->checkCustomQuestions(...)] : parent::after($generator)),
        ];
    }

    public function messages(): array
    {
        return [
            ...parent::messages(),
            'questions.required' => 'Tulis sekurang-kurangnya satu soalan.',
            'questions.max' => 'Satu topik boleh mengandungi paling banyak :max soalan.',
        ];
    }

    /** @return array<string, mixed> */
    public function topicAttributes(): array
    {
        $data = $this->safe()->only(['title', 'is_active', 'question_source', 'operation_type', 'year_level', 'min_value', 'max_value']);

        if ($this->isCustom()) {
            $numbers = collect($this->validated('questions'))->flatMap(fn (array $row) => [(int) $row['left'], (int) $row['right']]);
            $data['min_value'] = $numbers->min();
            $data['max_value'] = $numbers->max();
        }

        return $data;
    }

    /** @return list<array{left_number: int, right_number: int, position: int}> */
    public function customQuestions(): array
    {
        return $this->isCustom()
            ? array_map(fn (array $row, int $index) => [
                'left_number' => (int) $row['left'],
                'right_number' => (int) $row['right'],
                'position' => $index + 1,
            ], $this->validated('questions'), array_keys($this->validated('questions')))
            : [];
    }

    private function isCustom(): bool
    {
        return $this->input('question_source') === QuestionSource::Sendiri->value;
    }

    /** Analitik mengira penguasaan mengikut operasi topik, jadi operasi dan tahun tidak boleh bertukar selepas dijawab. */
    private function rejectChangeAfterAnswered(Validator $validator): void
    {
        $topic = $this->route('topic');

        if (! $topic || ! $topic->quizSessions()->exists()) {
            return;
        }

        if ($this->input('operation_type') !== $topic->operation_type->value || $this->integer('year_level') !== $topic->year_level) {
            $validator->errors()->add('operation_type', 'Murid sudah menjawab topik ini, jadi operasi dan tahun tidak boleh ditukar. Tambah topik baharu.');
        }
    }

    private function checkCustomQuestions(Validator $validator): void
    {
        if ($validator->errors()->isNotEmpty()) {
            return;
        }

        $operation = $this->enum('operation_type', OperationType::class);
        $year = $this->integer('year_level');
        $ceiling = config('gamimath.year_ceiling')[$year];

        foreach ($this->input('questions') as $index => $row) {
            [$left, $right] = [(int) $row['left'], (int) $row['right']];

            $problem = match (true) {
                $operation === OperationType::Tolak && $left < $right => 'nombor pertama mesti lebih besar atau sama dengan nombor kedua.',
                $operation === OperationType::Bahagi && $right === 0 => 'nombor tidak boleh dibahagi dengan sifar.',
                $operation === OperationType::Bahagi && $left % $right !== 0 => "{$left} ÷ {$right} mempunyai baki. Pilih nombor yang habis dibahagi.",
                max($left, $right, $operation->calculate($left, $right)) > $ceiling => "nombor terbesar bagi Tahun {$year} ialah {$ceiling}.",
                default => null,
            };

            if ($problem) {
                $validator->errors()->add("questions.{$index}", 'Soalan '.($index + 1).": {$problem}");
            }
        }
    }
}
