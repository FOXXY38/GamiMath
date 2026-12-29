<?php

namespace Database\Seeders;

use App\Models\Badge;
use Illuminate\Database\Seeder;

/** Lencana yang boleh dikumpul oleh murid. Selamat dijalankan berulang kali. */
class BadgeSeeder extends Seeder
{
    public function run(): void
    {
        $badges = [
            ['Langkah Pertama', 'Mendapat XP buat kali pertama.', 'mula', 10, null],
            ['Penjelajah Laut', 'Mengumpul 200 XP.', 'penjelajah', 200, null],
            ['Kapten Laut', 'Mengumpul 800 XP.', 'kapten', 800, null],
            ['Lagenda Gami', 'Mengumpul 2000 XP.', 'lagenda', 2000, null],
            ['Wira Tambah', 'Mengumpul 150 XP daripada operasi tambah.', 'tambah', 150, 'tambah'],
            ['Wira Tolak', 'Mengumpul 150 XP daripada operasi tolak.', 'tolak', 150, 'tolak'],
            ['Juara Sifir', 'Mengumpul 150 XP daripada operasi darab.', 'darab', 150, 'darab'],
            ['Jaguh Bahagi', 'Mengumpul 150 XP daripada operasi bahagi.', 'bahagi', 150, 'bahagi'],
        ];

        foreach ($badges as [$name, $description, $icon, $threshold, $operation]) {
            Badge::updateOrCreate(['badge_name' => $name], [
                'description' => $description,
                'icon_path' => "images/lencana/{$icon}.svg",
                'xp_threshold' => $threshold,
                'operation_type' => $operation,
            ]);
        }
    }
}
