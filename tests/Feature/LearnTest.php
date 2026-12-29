<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LearnTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_operation_and_year_has_a_guided_lesson_without_records(): void
    {
        $this->actingAs(User::factory()->create());

        foreach (['tambah', 'tolak', 'darab', 'bahagi'] as $operation) {
            foreach ([1, 2, 3] as $year) {
                $this->get(route('murid.learn.show', [$operation, 'tahun' => $year]))->assertOk();
                $lesson = $this->getJson(route('murid.learn.question', [$operation, 'tahun' => $year]))->assertOk()->json();
                $this->assertSame($operation, $lesson['question']['operation']);
                $this->assertNotEmpty($lesson['solution']['steps']);
            }
        }
        $this->assertDatabaseEmpty('quiz_sessions');
    }
}
