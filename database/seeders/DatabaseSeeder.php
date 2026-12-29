<?php

namespace Database\Seeders;

use App\Http\Controllers\AuthController;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([BadgeSeeder::class, GuruSeeder::class]);

        if (AuthController::demoEnabled()) {
            $this->call(DemoSeeder::class);
        }
    }
}
