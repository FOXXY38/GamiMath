<?php

namespace Database\Factories;

use App\Enums\OperationType;
use App\Models\Topic;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Topic> */
class TopicFactory extends Factory
{
    public function definition(): array
    {
        return [
            'created_by' => User::factory()->guru(),
            'title' => 'Tambah hingga 50',
            'operation_type' => OperationType::Tambah,
            'year_level' => 2,
            'min_value' => 1,
            'max_value' => 50,
            'is_active' => true,
        ];
    }
}
