<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

/** Akaun dan topik contoh untuk pembangunan. Selamat dijalankan berulang kali. */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $guru = User::firstOrNew(['email' => 'guru.demo@gamimath.test']);
        $guru->name = 'Cikgu Demo';
        $guru->role = Role::Guru;
        $guru->save();

        User::firstOrCreate(['email' => 'murid.demo@gamimath.test'], ['name' => 'Murid Demo']);

        $topics = [
            ['Tambah hingga 10', 'tambah', 1, 1, 10],
            ['Tambah hingga 100', 'tambah', 1, 1, 100],
            ['Tolak hingga 20', 'tolak', 1, 1, 20],
            ['Tambah hingga 50', 'tambah', 2, 1, 50],
            ['Tambah hingga 1000', 'tambah', 2, 100, 1000],
            ['Tolak hingga 100', 'tolak', 2, 10, 100],
            ['Sifir 1 hingga 5', 'darab', 2, 1, 5],
            ['Bahagi dengan 1 hingga 5', 'bahagi', 2, 1, 5],
            ['Tambah hingga 10 000', 'tambah', 3, 1000, 10000],
            ['Tolak hingga 10 000', 'tolak', 3, 1000, 10000],
            ['Sifir 6 hingga 9', 'darab', 3, 6, 9],
            ['Bahagi dengan 6 hingga 9', 'bahagi', 3, 6, 9],
        ];

        foreach ($topics as [$title, $operation, $year, $min, $max]) {
            $guru->topics()->firstOrCreate(
                ['title' => $title, 'operation_type' => $operation, 'year_level' => $year],
                ['min_value' => $min, 'max_value' => $max, 'is_active' => true],
            );
        }
    }
}
