<?php

namespace Tests\Unit;

use App\Enums\OperationType;
use App\Services\MathQuestionGenerator;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class MathQuestionGeneratorTest extends TestCase
{
    public static function ranges(): array
    {
        return [
            'tambah' => [OperationType::Tambah, 1, 50],
            'tambah julat kecil' => [OperationType::Tambah, 1, 6],
            'tambah besar' => [OperationType::Tambah, 1000, 10000],
            'tolak' => [OperationType::Tolak, 1, 50],
            'tolak julat kecil' => [OperationType::Tolak, 0, 4],
            'darab' => [OperationType::Darab, 2, 12],
            'darab julat kecil' => [OperationType::Darab, 6, 9],
            'bahagi' => [OperationType::Bahagi, 1, 100],
            'bahagi julat kecil' => [OperationType::Bahagi, 1, 5],
        ];
    }

    #[DataProvider('ranges')]
    public function test_questions_are_correct_unique_and_within_range(OperationType $operation, int $min, int $max): void
    {
        $generator = new MathQuestionGenerator;

        for ($run = 0; $run < 100; $run++) {
            $set = $generator->generateQuestionSet($operation, $min, $max, 10);

            $this->assertCount(10, $set);
            $this->assertCount(10, array_unique(array_column($set, 'expression')));

            foreach ($set as $question) {
                [$a, $symbol, $b] = explode(' ', $question['expression']);
                [$a, $b, $answer] = [(int) $a, (int) $b, $question['answer']];

                $this->assertSame($operation->symbol(), $symbol);
                $this->assertGreaterThanOrEqual($min, $b);
                $this->assertGreaterThanOrEqual(0, $answer);

                match ($operation) {
                    OperationType::Tambah => $this->assertTrue($a >= $min && $a + $b === $answer && $answer <= $max),
                    OperationType::Tolak => $this->assertTrue($a <= $max && $a - $b === $answer),
                    OperationType::Darab => $this->assertTrue($a >= $min && $a <= $max && $b <= $max && $a * $b === $answer),
                    OperationType::Bahagi => $this->assertTrue($a % $b === 0 && intdiv($a, $b) === $answer && $b <= $max && $answer <= $max),
                };
            }
        }
    }

    public function test_count_possible_matches_a_full_listing(): void
    {
        $generator = new MathQuestionGenerator;

        foreach (OperationType::cases() as $operation) {
            foreach ([[1, 3], [2, 5], [1, 7]] as [$min, $max]) {
                $count = $generator->countPossible($operation, $min, $max);
                $this->assertCount($count, $generator->generateQuestionSet($operation, $min, $max, $count));
            }
        }
    }

    public function test_impossible_range_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new MathQuestionGenerator)->generateQuestionSet(OperationType::Tambah, 10, 15, 10);
    }

    public function test_answers_are_validated(): void
    {
        $generator = new MathQuestionGenerator;
        $this->assertTrue($generator->validateAnswer(['expression' => '1 + 1', 'answer' => 2], 2));
        $this->assertFalse($generator->validateAnswer(['expression' => '1 + 1', 'answer' => 2], 3));
    }
}
