<?php

namespace App\Services;

/** Menyebut nombor dalam Bahasa Melayu, supaya suara tidak membacanya dalam bahasa lain. */
class MalayNumber
{
    private const DIGITS = ['sifar', 'satu', 'dua', 'tiga', 'empat', 'lima', 'enam', 'tujuh', 'lapan', 'sembilan'];

    public function words(int $number): string
    {
        return match (true) {
            $number < 10 => self::DIGITS[$number],
            $number === 10 => 'sepuluh',
            $number === 11 => 'sebelas',
            $number < 20 => self::DIGITS[$number - 10].' belas',
            $number < 100 => $this->join(self::DIGITS[intdiv($number, 10)].' puluh', $number % 10),
            $number < 200 => $this->join('seratus', $number - 100),
            $number < 1000 => $this->join(self::DIGITS[intdiv($number, 100)].' ratus', $number % 100),
            $number < 2000 => $this->join('seribu', $number - 1000),
            default => $this->join($this->words(intdiv($number, 1000)).' ribu', $number % 1000),
        };
    }

    private function join(string $head, int $rest): string
    {
        return $rest === 0 ? $head : $head.' '.$this->words($rest);
    }
}
