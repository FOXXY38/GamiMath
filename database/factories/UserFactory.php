<?php

namespace Database\Factories;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<User> */
class UserFactory extends Factory
{
    public function definition(): array
    {
        return [
            'google_id' => fake()->unique()->numerify('####################'),
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'role' => Role::Murid,
            'year_level' => 2,
            'class_name' => '2 CEMPAKA',
        ];
    }

    public function guru(): static
    {
        return $this->state(['role' => Role::Guru, 'year_level' => null, 'class_name' => null]);
    }

    public function newMurid(): static
    {
        return $this->state(['year_level' => null, 'class_name' => null]);
    }
}
