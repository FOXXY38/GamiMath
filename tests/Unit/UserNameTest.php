<?php

namespace Tests\Unit;

use App\Models\User;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class UserNameTest extends TestCase
{
    public static function delimaNames(): array
    {
        return [
            'bin' => ['MUHAMMAD AIMAN BIN ALI', 'Muhammad Aiman'],
            'binti' => ["NUR'AIN SOFEA BINTI ABU BAKAR", "Nur'ain Sofea"],
            'a/l' => ['KAVIN A/L RAJU', 'Kavin'],
            'a/p' => ['PRIYA DEVI A/P MANIAM', 'Priya Devi'],
            'anak' => ['JOSHUA ANAK LIAT', 'Joshua'],
            'tiada nama bapa' => ['TAN MEI LING', 'Tan Mei Ling'],
            'bin di dalam nama' => ['ROBIN BINTANG', 'Robin Bintang'],
            'ruang berlebihan' => ['  SITI   AMINAH  BINTI  OMAR ', 'Siti Aminah'],
        ];
    }

    #[DataProvider('delimaNames')]
    public function test_pupil_is_greeted_by_own_name_without_the_fathers_name(string $delimaName, string $expected): void
    {
        $this->assertSame($expected, (new User(['name' => $delimaName]))->firstName());
    }
}
