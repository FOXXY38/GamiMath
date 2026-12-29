<?php

namespace App\Services;

/** Tahap murid mengikut jumlah XP. Setiap tahap membuka seekor haiwan laut. */
class LevelSystem
{
    public function levelFor(int $xp): int
    {
        return count(array_filter(config('gamimath.levels'), fn (array $level) => $xp >= $level[0]));
    }

    public function emoji(int $level): string
    {
        return config('gamimath.levels')[$level - 1][1];
    }

    /** @return array{level: int, xp: int, emoji: string, name: string, next: string|null, needed: int|null, percent: int} */
    public function progress(int $xp): array
    {
        $levels = config('gamimath.levels');
        $level = $this->levelFor($xp);
        [$from, $emoji, $name] = $levels[$level - 1];
        $next = $levels[$level] ?? null;

        return [
            'level' => $level,
            'xp' => $xp,
            'emoji' => $emoji,
            'name' => $name,
            'next' => $next[1] ?? null,
            'needed' => $next[0] ?? null,
            'percent' => $next ? intdiv(($xp - $from) * 100, $next[0] - $from) : 100,
        ];
    }
}
