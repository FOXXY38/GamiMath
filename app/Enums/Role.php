<?php

namespace App\Enums;

enum Role: string
{
    case Guru = 'guru';
    case Murid = 'murid';

    /** ID DELIMa: g-nombor untuk guru, m-nombor untuk murid. Null jika bukan ID DELIMa. */
    public static function fromDelimaEmail(string $email): ?self
    {
        if (! preg_match('/^([gm])-\d+@moe-dl\.edu\.my$/D', $email, $matches)) {
            return null;
        }

        return $matches[1] === 'g' ? self::Guru : self::Murid;
    }

    public function homeRoute(): string
    {
        return match ($this) {
            self::Guru => 'guru.dashboard',
            self::Murid => 'murid.home',
        };
    }
}
