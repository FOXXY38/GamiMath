<?php

namespace App\Services;

use App\Enums\OperationType;

/**
 * Menyusun soalan dalam bentuk lazim dan menerangkan pengiraannya satu persatu.
 *
 * Setiap petak dinamakan "baris:lajur". Lajur 0 ialah rumah sa, 1 rumah puluh
 * dan seterusnya. Baris: carry, top, bottom, answer, serta baris kerja (p0, p1
 * bagi darab; w0, w1 bagi bahagi). Langkah dipaparkan oleh lazim.js.
 *
 * @phpstan-type Step array{say: string, show: string, focus: list<string>, write: list<array{cell: string, text: string}>, strike: list<string>, clear: list<string>}
 */
class StandardForm
{
    private const PLACES = ['sa', 'puluh', 'ratus', 'ribu', 'puluh ribu', 'ratus ribu', 'juta'];

    /** @var list<Step> */
    private array $steps = [];

    /** @var list<string> */
    private array $workRows = [];

    public function __construct(private MalayNumber $malay) {}

    /**
     * Susun atur soalan tanpa mendedahkan jawapan.
     *
     * @param  array{expression: string, answer: int, choices?: list<int>}  $question
     * @return array{expression: string, operation: string, symbol: string, top: int, bottom: int, width: int, choices: list<int>|null}
     */
    public function question(array $question): array
    {
        [$top, $operation, $bottom] = $this->parse($question['expression']);

        return [
            'expression' => $question['expression'],
            'operation' => $operation->value,
            'symbol' => $operation->symbol(),
            'top' => $top,
            'bottom' => $bottom,
            'width' => match ($operation) {
                OperationType::Tambah => max(strlen((string) $top), strlen((string) $bottom)) + 1,
                OperationType::Darab => strlen((string) $top) + strlen((string) $bottom),
                default => strlen((string) $top),
            },
            'choices' => $question['choices'] ?? null,
        ];
    }

    /** @return array{say: string, work_rows: list<string>, steps: list<Step>} */
    public function solution(string $expression): array
    {
        [$top, $operation, $bottom] = $this->parse($expression);
        $this->steps = [];
        $this->workRows = [];

        match ($operation) {
            OperationType::Tambah => $this->addColumns(['top' => $top, 'bottom' => $bottom]),
            OperationType::Tolak => $this->subtract($top, $bottom),
            OperationType::Darab => $this->multiply($top, $bottom),
            OperationType::Bahagi => $this->divide($top, $bottom),
        };

        return [
            'say' => $this->equation($top, $operation, $bottom, $operation->calculate($top, $bottom)),
            'work_rows' => $this->workRows,
            'steps' => $this->steps,
        ];
    }

    /** Bagi darab, nombor yang lebih banyak digit diletakkan di atas. */
    private function parse(string $expression): array
    {
        [$left, $symbol, $right] = explode(' ', $expression);
        $operation = OperationType::fromSymbol($symbol);
        [$left, $right] = [(int) $left, (int) $right];

        return $operation === OperationType::Darab && strlen((string) $right) > strlen((string) $left)
            ? [$right, $operation, $left]
            : [$left, $operation, $right];
    }

    /** @param  array<string, int>  $numbers  Nombor mengikut nama baris. */
    private function addColumns(array $numbers): void
    {
        $width = max(array_map(fn (int $number) => strlen((string) $number), $numbers));
        $carry = 0;

        for ($column = 0; $column < $width; $column++) {
            $parts = [];
            foreach ($numbers as $row => $number) {
                if ($column < strlen((string) $number)) {
                    $parts["{$row}:{$column}"] = $this->digit($number, $column);
                }
            }

            $sum = array_sum($parts) + $carry;
            $terms = [...array_values($parts), ...($carry ? [$carry] : [])];
            $focus = [...array_keys($parts), ...($carry ? ["carry:{$column}"] : [])];
            $say = $this->place($column).'. '.(count($terms) > 1
                ? $this->sentence(implode(' tambah ', array_map($this->malay->words(...), $terms)).' sama dengan '.$this->malay->words($sum)).' '
                : '');
            $show = count($terms) > 1 ? implode(' + ', $terms)." = {$sum}" : (string) $sum;

            if ($sum >= 10 && $column < $width - 1) {
                $carry = intdiv($sum, 10);
                $this->step($say.$this->writeAndCarry($sum % 10, $carry), $show, $focus, [
                    ['cell' => "answer:{$column}", 'text' => (string) ($sum % 10)],
                    ['cell' => 'carry:'.($column + 1), 'text' => (string) $carry],
                ]);
            } else {
                $carry = 0;
                $this->step($say.$this->write($sum), $show, $focus, $this->cells('answer', $sum, $column));
            }
        }
    }

    private function subtract(int $top, int $bottom): void
    {
        $digits = array_map('intval', array_reverse(str_split((string) $top)));
        $answerWidth = strlen((string) ($top - $bottom));

        foreach (array_keys($digits) as $column) {
            $hasBottom = $column < strlen((string) $bottom);
            $take = $hasBottom ? $this->digit($bottom, $column) : 0;
            $focus = ["top:{$column}", "carry:{$column}", ...($hasBottom ? ["bottom:{$column}"] : [])];

            if ($digits[$column] < $take) {
                $this->borrow($digits, $column, $take, $focus);
            }

            $value = $digits[$column];
            $result = $value - $take;
            $say = $this->place($column).'. '.($hasBottom
                ? $this->sentence("{$this->malay->words($value)} tolak {$this->malay->words($take)} sama dengan {$this->malay->words($result)}").' '
                : '');
            $needed = $column < $answerWidth;

            $this->step(
                $say.($needed ? $this->write($result) : 'Sifar di hadapan tidak perlu ditulis.'),
                $hasBottom ? "{$value} − {$take} = {$result}" : (string) $result,
                $focus,
                $needed ? $this->cells('answer', $result, $column) : [],
            );
        }
    }

    /** Kumpul semula: pinjam daripada rumah terdekat yang bukan sifar. */
    private function borrow(array &$digits, int $column, int $take, array $focus): void
    {
        $from = $column + 1;
        while ($digits[$from] === 0) {
            $from++;
        }

        $before = $digits[$column];
        $write = [];
        $strike = [];

        $digits[$from]--;
        for ($between = $from - 1; $between > $column; $between--) {
            $digits[$between] = 9;
        }
        $digits[$column] += 10;

        for ($changed = $from; $changed >= $column; $changed--) {
            $write[] = ['cell' => "carry:{$changed}", 'text' => (string) $digits[$changed]];
            $strike[] = "top:{$changed}";
        }

        $this->step(
            $this->place($column).'. '.$this->sentence("{$this->malay->words($before)} tidak cukup untuk ditolak {$this->malay->words($take)}")
                ." Pinjam satu daripada rumah {$this->placeName($from)}. Sekarang ada {$this->malay->words($digits[$column])}.",
            "{$before} → {$digits[$column]}",
            [...$focus, "top:{$from}"],
            $write,
            $strike,
        );
    }

    private function multiply(int $top, int $bottom): void
    {
        if ($top < 10 && $bottom < 10 && $top > 0 && $bottom > 0) {
            $this->skipCount($bottom, $top, ['top:0', 'bottom:0']);
        }

        if ($bottom < 10) {
            $this->multiplyRow($top, $bottom, 0, 'answer');

            return;
        }

        $rows = [];
        for ($shift = 0; $shift < strlen((string) $bottom); $shift++) {
            $digit = $this->digit($bottom, $shift);
            $rows["p{$shift}"] = $top * $digit * 10 ** $shift;
            $this->workRows[] = "p{$shift}";
            $this->multiplyRow($top, $digit, $shift, "p{$shift}");
        }

        $this->step('Sekarang tambah semua baris.', '+', array_map(fn (string $row) => "{$row}:0", array_keys($rows)), [], [], ['carry']);
        $this->addColumns($rows);
    }

    private function multiplyRow(int $top, int $digit, int $shift, string $row): void
    {
        $clear = $shift > 0 ? ['carry'] : [];

        if ($digit === 0 || $top === 0) {
            $this->step('Apa-apa nombor darab sifar sama dengan sifar. Tulis sifar.', '× 0 = 0', ["bottom:{$shift}"], [['cell' => "{$row}:0", 'text' => '0']], [], $clear);

            return;
        }

        if ($shift > 0) {
            $zeros = array_map(fn (int $column) => ['cell' => "{$row}:{$column}", 'text' => '0'], range(0, $shift - 1));
            $this->step("Sekarang darab dengan digit rumah {$this->placeName($shift)}. Letak sifar dahulu.", str_repeat('0', $shift), ["bottom:{$shift}"], $zeros, [], $clear);
        }

        $width = strlen((string) $top);
        $carry = 0;

        for ($column = 0; $column < $width; $column++) {
            $value = $this->digit($top, $column);
            $product = $digit * $value;
            $total = $product + $carry;
            $say = $this->sentence("{$this->malay->words($digit)} darab {$this->malay->words($value)} sama dengan {$this->malay->words($product)}");
            $show = "{$digit} × {$value} = {$product}";

            if ($carry > 0) {
                $say .= " Tambah {$this->malay->words($carry)}, jadi {$this->malay->words($total)}.";
                $show .= ", + {$carry} = {$total}";
            }

            $focus = ["bottom:{$shift}", "top:{$column}", ...($carry ? ["carry:{$column}"] : [])];
            $target = $column + $shift;

            if ($total >= 10 && $column < $width - 1) {
                $carry = intdiv($total, 10);
                $this->step("{$say} ".$this->writeAndCarry($total % 10, $carry), $show, $focus, [
                    ['cell' => "{$row}:{$target}", 'text' => (string) ($total % 10)],
                    ['cell' => 'carry:'.($column + 1), 'text' => (string) $carry],
                ]);
            } else {
                $carry = 0;
                $this->step("{$say} {$this->write($total)}", $show, $focus, $this->cells($row, $total, $target));
            }
        }
    }

    private function divide(int $dividend, int $divisor): void
    {
        $quotient = intdiv($dividend, $divisor);
        if ($divisor < 10 && $quotient > 0 && $quotient < 10) {
            $this->skipCount($divisor, $quotient, ['top:0', 'bottom:0']);
        }

        $digits = array_map('intval', str_split((string) $dividend));
        $last = count($digits) - 1;
        $current = 0;
        $started = false;
        $source = 'top';
        $focus = [];

        foreach ($digits as $position => $digit) {
            $column = $last - $position;
            $current = $current * 10 + $digit;
            $focus[] = "{$source}:{$column}";
            $nextDigit = $digits[$position + 1] ?? null;

            if (! $started && $current < $divisor && $nextDigit !== null) {
                $next = $current * 10 + $nextDigit;
                $this->step(
                    $this->sentence("{$this->malay->words($current)} tidak cukup untuk dibahagi {$this->malay->words($divisor)}")." Ambil {$this->malay->words($next)}.",
                    "{$current} < {$divisor}",
                    [...$focus, 'bottom:0'],
                );

                continue;
            }

            $started = true;
            $times = intdiv($current, $divisor);
            $product = $times * $divisor;
            $rest = $current - $product;
            $words = fn (int $number) => $this->malay->words($number);

            $this->step(
                ($times === 0 && $current > 0
                    ? $this->sentence("{$words($current)} tidak cukup untuk dibahagi {$words($divisor)}")
                    : $this->sentence("{$words($current)} bahagi {$words($divisor)} ".($rest ? 'dapat' : 'sama dengan')." {$words($times)}"))
                    ." Tulis {$words($times)} di atas.",
                "{$current} ÷ {$divisor} → {$times}",
                [...$focus, 'bottom:0'],
                [['cell' => "answer:{$column}", 'text' => (string) $times]],
            );

            $down = $nextDigit === null ? '' : ' Turunkan '.$words($nextDigit).'.';
            $downCell = $nextDigit === null ? [] : [['cell' => 'row:'.($column - 1), 'text' => (string) $nextDigit]];

            // Sifar kali: tiada apa-apa untuk ditolak, turunkan digit seterusnya sahaja.
            if ($times === 0) {
                if ($nextDigit !== null) {
                    $this->step(trim($down), "↓ {$nextDigit}", ['top:'.($column - 1)], $this->inRow($downCell, $source));
                }

                continue;
            }

            $productRow = 'w'.count($this->workRows);
            $this->workRows[] = $productRow;
            $this->step(
                $this->sentence("{$words($times)} darab {$words($divisor)} sama dengan {$words($product)}")." Tulis {$words($product)} di bawah.",
                "{$times} × {$divisor} = {$product}",
                ["answer:{$column}", 'bottom:0'],
                $this->cells($productRow, $product, $column),
            );

            $restRow = 'w'.count($this->workRows);
            $this->workRows[] = $restRow;
            $this->step(
                $this->sentence("{$words($current)} tolak {$words($product)} sama dengan {$words($rest)}").$down,
                "{$current} − {$product} = {$rest}",
                [...$focus, ...array_column($this->cells($productRow, $product, $column), 'cell')],
                [
                    ...($rest > 0 || $nextDigit === null ? $this->cells($restRow, $rest, $column) : []),
                    ...$this->inRow($downCell, $restRow),
                ],
            );

            $focus = $rest > 0 ? array_column($this->cells($restRow, $rest, $column), 'cell') : [];
            $current = $rest;
            $source = $restRow;
        }
    }

    /** Sifir sebagai kiraan langkau: 3 × 4 dikira 4, 8, 12. */
    private function skipCount(int $size, int $times, array $focus): void
    {
        $counts = array_map(fn (int $time) => $time * $size, range(1, $times));

        $this->step(
            $this->sentence("Kira {$this->malay->words($size)}, sebanyak {$this->malay->words($times)} kali: ".implode(', ', array_map($this->malay->words(...), $counts))),
            implode(' → ', $counts),
            $focus,
        );
    }

    /** @param  list<array{cell: string, text: string}>  $write */
    private function step(string $say, string $show, array $focus, array $write = [], array $strike = [], array $clear = []): void
    {
        $this->steps[] = compact('say', 'show', 'focus', 'write', 'strike', 'clear');
    }

    /** Menulis nombor ke dalam satu baris, dengan digit terakhirnya di lajur $column. */
    private function cells(string $row, int $number, int $column): array
    {
        return array_map(
            fn (string $digit, int $offset) => ['cell' => "{$row}:".($column + $offset), 'text' => $digit],
            $digits = array_reverse(str_split((string) $number)),
            array_keys($digits),
        );
    }

    private function inRow(array $cells, string $row): array
    {
        return array_map(fn (array $cell) => [...$cell, 'cell' => str_replace('row:', "{$row}:", $cell['cell'])], $cells);
    }

    private function digit(int $number, int $column): int
    {
        return intdiv($number, 10 ** $column) % 10;
    }

    private function place(int $column): string
    {
        return "Rumah {$this->placeName($column)}";
    }

    private function placeName(int $column): string
    {
        return self::PLACES[$column];
    }

    private function write(int $number): string
    {
        return "Tulis {$this->malay->words($number)}.";
    }

    private function writeAndCarry(int $digit, int $carry): string
    {
        return "Tulis {$this->malay->words($digit)}, bawa {$this->malay->words($carry)}.";
    }

    private function sentence(string $text): string
    {
        return ucfirst($text).'.';
    }

    private function equation(int $top, OperationType $operation, int $bottom, int $answer): string
    {
        return $this->sentence("{$this->malay->words($top)} {$operation->value} {$this->malay->words($bottom)} sama dengan {$this->malay->words($answer)}");
    }
}
