<?php

namespace App\Enums;

use InvalidArgumentException;

enum OperationType: string
{
    case Tambah = 'tambah';
    case Tolak = 'tolak';
    case Darab = 'darab';
    case Bahagi = 'bahagi';

    public function label(): string
    {
        return ucfirst($this->value);
    }

    public function symbol(): string
    {
        return match ($this) {
            self::Tambah => '+',
            self::Tolak => '−',
            self::Darab => '×',
            self::Bahagi => '÷',
        };
    }

    public static function fromSymbol(string $symbol): self
    {
        foreach (self::cases() as $case) {
            if ($case->symbol() === $symbol) {
                return $case;
            }
        }

        throw new InvalidArgumentException("Simbol operasi tidak dikenali: {$symbol}");
    }

    public function calculate(int $left, int $right): int
    {
        return match ($this) {
            self::Tambah => $left + $right,
            self::Tolak => $left - $right,
            self::Darab => $left * $right,
            self::Bahagi => intdiv($left, $right),
        };
    }

    /** Bagi darab dan bahagi, julat topik merujuk kepada nombor sifir. */
    public function isTimesTable(): bool
    {
        return $this === self::Darab || $this === self::Bahagi;
    }

    /** Penerangan maksud julat nombor, dipaparkan kepada guru. */
    public function rangeHint(): string
    {
        return match ($this) {
            self::Tambah => 'Setiap nombor sekurang-kurangnya nilai minimum, dan jumlahnya tidak melebihi nilai maksimum.',
            self::Tolak => 'Kedua-dua nombor berada dalam julat ini, dan jawapan tidak pernah negatif.',
            self::Darab => 'Julat ini ialah nombor sifir yang didarab. Contoh: 2 hingga 5 menghasilkan 2 × 2 hingga 5 × 5.',
            self::Bahagi => 'Julat ini ialah pembahagi dan jawapan. Soalan sentiasa habis dibahagi tanpa baki.',
        };
    }
}
