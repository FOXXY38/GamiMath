<?php

namespace App\Services;

use App\Enums\OperationType;
use App\Models\CustomQuestion;
use App\Models\Topic;
use InvalidArgumentException;

/**
 * Menjana soalan daripada julat topik, atau mengambil soalan yang ditulis oleh guru.
 *
 * Setiap soalan ialah ['expression' => '12 + 5', 'answer' => 17], dengan
 * 'choices' apabila soalan itu dijawab dengan memilih gelembung.
 */
class MathQuestionGenerator
{
    /** @return list<array{expression: string, answer: int, choices?: list<int>}> */
    public function questionsFor(Topic $topic): array
    {
        $questions = $topic->usesCustomQuestions()
            ? $topic->customQuestions->map(fn (CustomQuestion $question) => [
                'expression' => "{$question->left_number} {$topic->operation_type->symbol()} {$question->right_number}",
                'answer' => $topic->operation_type->calculate($question->left_number, $question->right_number),
            ])->all()
            : $this->generateQuestionSet($topic->operation_type, $topic->min_value, $topic->max_value, config('gamimath.questions_per_session'));

        return array_map($this->withBubbles(...), $questions, array_keys($questions));
    }

    /** Menambah pilihan jawapan pada setiap soalan keempat. */
    public function withBubbles(array $question, int $index): array
    {
        return ($index + 1) % config('gamimath.bubble_every') === 0
            ? [...$question, 'choices' => $this->choices($question['answer'])]
            : $question;
    }

    /**
     * Jawapan betul bersama tiga jawapan yang hampir sama.
     *
     * @return list<int>
     */
    public function choices(int $answer): array
    {
        $near = [$answer + 1, $answer - 1, $answer + 2, $answer - 2, $answer + 10, $answer - 10, (int) strrev((string) $answer)];
        $wrong = array_values(array_unique(array_filter($near, fn (int $number) => $number >= 0 && $number !== $answer)));
        shuffle($wrong);

        $choices = [$answer, ...array_slice($wrong, 0, 3)];
        shuffle($choices);

        return $choices;
    }

    /**
     * Set soalan rawak tanpa ulangan. Jika julat terlalu kecil, set yang
     * dipulangkan mungkin lebih pendek daripada $total.
     *
     * @return list<array{expression: string, answer: int}>
     */
    public function generateQuestionSet(OperationType $operation, int $min, int $max, int $total): array
    {
        $possible = $this->countPossible($operation, $min, $max);

        if ($possible === 0) {
            throw new InvalidArgumentException("Julat {$min}-{$max} tidak menghasilkan soalan {$operation->value}.");
        }

        // Julat kecil: senaraikan semua soalan supaya cabutan rawak tidak berulang-ulang gagal.
        if ($possible <= $total * 3) {
            $all = $this->allQuestions($operation, $min, $max);
            shuffle($all);

            return array_slice($all, 0, $total);
        }

        $set = [];
        while (count($set) < $total) {
            $question = $this->generateSingleQuestion($operation, $min, $max);
            $set[$question['expression']] = $question;
        }

        return array_values($set);
    }

    /** @return array{expression: string, answer: int} */
    public function generateSingleQuestion(OperationType $operation, int $min, int $max): array
    {
        if ($operation === OperationType::Tambah) {
            $a = random_int($min, $max - $min);

            return $this->build($operation, $a, random_int($min, $max - $a));
        }

        if ($operation === OperationType::Tolak) {
            $a = random_int($min, $max);

            return $this->build($operation, $a, random_int($min, $a));
        }

        return $this->build($operation, random_int($min, $max), random_int($min, $max));
    }

    public function validateAnswer(array $question, int $answer): bool
    {
        return $question['answer'] === $answer;
    }

    /** Bilangan soalan berbeza yang boleh dijana daripada julat ini. */
    public function countPossible(OperationType $operation, int $min, int $max): int
    {
        if ($min < 0 || $max < $min || ($operation === OperationType::Bahagi && $min < 1)) {
            return 0;
        }

        $span = match ($operation) {
            OperationType::Tambah => $max - 2 * $min + 1,
            default => $max - $min + 1,
        };

        if ($span <= 0) {
            return 0;
        }

        return $operation->isTimesTable() ? $span ** 2 : intdiv($span * ($span + 1), 2);
    }

    /** Nombor terbesar yang boleh muncul dalam soalan atau jawapan. */
    public function largestNumber(OperationType $operation, int $max): int
    {
        return $operation->isTimesTable() ? $max ** 2 : $max;
    }

    /** Hanya dipanggil apabila bilangan soalan sedikit. */
    private function allQuestions(OperationType $operation, int $min, int $max): array
    {
        $questions = [];
        $lastA = $operation === OperationType::Tambah ? $max - $min : $max;

        for ($a = $min; $a <= $lastA; $a++) {
            $lastB = match ($operation) {
                OperationType::Tambah => $max - $a,
                OperationType::Tolak => $a,
                default => $max,
            };

            for ($b = $min; $b <= $lastB; $b++) {
                $questions[] = $this->build($operation, $a, $b);
            }
        }

        return $questions;
    }

    /** Bagi bahagi, $a ialah jawapan dan $b ialah pembahagi, jadi tiada baki. */
    private function build(OperationType $operation, int $a, int $b): array
    {
        [$left, $answer] = match ($operation) {
            OperationType::Tambah => [$a, $a + $b],
            OperationType::Tolak => [$a, $a - $b],
            OperationType::Darab => [$a, $a * $b],
            OperationType::Bahagi => [$a * $b, $a],
        };

        return ['expression' => "{$left} {$operation->symbol()} {$b}", 'answer' => $answer];
    }
}
