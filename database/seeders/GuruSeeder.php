<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

/** Mendaftarkan guru daripada GURU_EMAILS dalam .env. Selamat dijalankan berulang kali. */
class GuruSeeder extends Seeder
{
    public function run(): void
    {
        foreach (config('gamimath.guru_emails') as $email) {
            $user = User::firstOrNew(['email' => $email]);
            $user->name ??= 'Guru'; // Diganti dengan nama Google semasa log masuk pertama.
            $user->role = Role::Guru;
            $user->save();
        }
    }
}
