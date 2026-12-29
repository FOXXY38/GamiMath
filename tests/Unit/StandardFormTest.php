<?php

namespace Tests\Unit;

use App\Enums\OperationType;
use App\Services\MalayNumber;
use App\Services\StandardForm;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class StandardFormTest extends TestCase
{
    private StandardForm $form;

    protected function setUp(): void
    {
        $this->form = new StandardForm(new MalayNumber);
    }

    public static function numbers(): array
    {
        return [[0, 'sifar'], [8, 'lapan'], [10, 'sepuluh'], [11, 'sebelas'], [15, 'lima belas'], [40, 'empat puluh'],
            [105, 'seratus lima'], [999, 'sembilan ratus sembilan puluh sembilan'], [1000, 'seribu'], [1011, 'seribu sebelas'],
            [10000, 'sepuluh ribu'], [100000, 'seratus ribu']];
    }

    #[DataProvider('numbers')]
    public function test_numbers_are_spoken_in_malay(int $number, string $words): void
    {
        $this->assertSame($words, (new MalayNumber)->words($number));
    }

    /** Mainkan setiap langkah, kemudian baca nombor yang tertulis pada satu baris. */
    private function written(array $solution, string $row): string
    {
        $cells = [];
        foreach ($solution['steps'] as $step) {
            foreach ($step['write'] as $write) {
                [$name, $column] = explode(':', $write['cell']);
                $cells[$name][(int) $column] = $write['text'];
            }
        }
        $cells = $cells[$row] ?? [];
        krsort($cells);

        return implode('', $cells);
    }

    /** Semua gabungan kecil, ditambah nombor besar yang rawak dan kes sempadan. */
    public function test_steps_always_write_the_correct_answer(): void
    {
        $pairs = [];
        for ($a = 0; $a <= 30; $a++) {
            for ($b = 0; $b <= 30; $b++) {
                $pairs[] = [$a, $b];
            }
        }
        mt_srand(7);
        for ($i = 0; $i < 1500; $i++) {
            $pairs[] = [mt_rand(0, 10000), mt_rand(0, 10000)];
            $pairs[] = [mt_rand(1, 120), mt_rand(1, 120)];
        }

        foreach ($pairs as [$a, $b]) {
            $this->assertWritten(OperationType::Tambah, $a, $b);
            $this->assertWritten(OperationType::Tolak, max($a, $b), min($a, $b));
            $this->assertWritten(OperationType::Darab, $a % 1000, $b % 1000);
            if ($b % 1000 > 0) {
                $this->assertWritten(OperationType::Bahagi, ($a % 1000) * ($b % 1000), $b % 1000);
            }
        }
    }

    private function assertWritten(OperationType $operation, int $left, int $right): void
    {
        $expression = "{$left} {$operation->symbol()} {$right}";
        $solution = $this->form->solution($expression);
        $layout = $this->form->question(['expression' => $expression, 'answer' => 0]);
        $answer = $operation->calculate($left, $right);

        $this->assertSame((string) $answer, $this->written($solution, 'answer'), $expression);
        $this->assertLessThanOrEqual($layout['width'], strlen((string) $answer), $expression);

        foreach ($solution['steps'] as $step) {
            foreach ([...array_column($step['write'], 'cell'), ...$step['focus'], ...$step['strike']] as $cell) {
                [$row, $column] = explode(':', $cell);
                $this->assertContains($row, ['carry', 'top', 'bottom', 'answer', ...$solution['work_rows']], $expression);
                $this->assertLessThan($layout['width'], (int) $column, "{$expression} {$cell}");
            }
        }
    }

    public function test_addition_carries_from_right_to_left(): void
    {
        $steps = $this->form->solution('47 + 35')['steps'];

        $this->assertSame('Rumah sa. Tujuh tambah lima sama dengan dua belas. Tulis dua, bawa satu.', $steps[0]['say']);
        $this->assertSame([['cell' => 'answer:0', 'text' => '2'], ['cell' => 'carry:1', 'text' => '1']], $steps[0]['write']);
        $this->assertSame('4 + 3 + 1 = 8', $steps[1]['show']);
    }

    public function test_subtraction_borrows_across_zeros(): void
    {
        $steps = $this->form->solution('302 − 5')['steps'];

        $this->assertStringContainsString('Pinjam satu daripada rumah ratus. Sekarang ada dua belas.', $steps[0]['say']);
        $this->assertSame(['top:2', 'top:1', 'top:0'], $steps[0]['strike']);
        $this->assertSame(['2', '9', '12'], array_column($steps[0]['write'], 'text'));
        $this->assertSame('12 − 5 = 7', $steps[1]['show']);
    }

    public function test_multiplication_shows_a_row_for_each_digit(): void
    {
        $solution = $this->form->solution('12 × 34');

        $this->assertSame(['p0', 'p1'], $solution['work_rows']);
        $this->assertSame(['48', '360', '408'], array_map(fn ($row) => $this->written($solution, $row), ['p0', 'p1', 'answer']));
    }

    public function test_division_multiplies_subtracts_and_brings_down(): void
    {
        $solution = $this->form->solution('84 ÷ 6');

        $this->assertSame(['8 ÷ 6 → 1', '1 × 6 = 6', '8 − 6 = 2', '24 ÷ 6 → 4', '4 × 6 = 24', '24 − 24 = 0'], array_column($solution['steps'], 'show'));
        $this->assertStringContainsString('Turunkan empat.', $solution['steps'][2]['say']);
        $this->assertSame(['6', '24', '24', '0'], array_map(fn ($row) => $this->written($solution, $row), $solution['work_rows']));
    }

    public function test_layout_puts_the_longer_number_on_top_and_hides_the_answer(): void
    {
        $layout = $this->form->question(['expression' => '6 × 12', 'answer' => 72]);

        $this->assertSame([12, 6, '6 × 12'], [$layout['top'], $layout['bottom'], $layout['expression']]);
        $this->assertArrayNotHasKey('answer', $layout);
    }
}
