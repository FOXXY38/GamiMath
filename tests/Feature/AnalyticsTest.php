<?php

namespace Tests\Feature;

use App\Models\QuizSession;
use App\Models\Topic;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Jadual 4.13, ujian 08. */
class AnalyticsTest extends TestCase
{
    use RefreshDatabase;

    public function test_results_are_grouped_by_operation_student_and_class(): void
    {
        $aina = User::factory()->create(['name' => 'Aina']);
        $badrul = User::factory()->create(['name' => 'Badrul', 'class_name' => '2 MAWAR']);
        User::factory()->create(['name' => 'Belum Main', 'year_level' => 1, 'class_name' => '1 MAWAR']);
        $tambah = Topic::factory()->create();
        $darab = Topic::factory()->create(['operation_type' => 'darab', 'max_value' => 5]);
        QuizSession::factory()->score(8)->create(['user_id' => $aina, 'topic_id' => $tambah]);
        QuizSession::factory()->score(4)->create(['user_id' => $aina, 'topic_id' => $darab]);
        QuizSession::factory()->score(6)->create(['user_id' => $badrul, 'topic_id' => $tambah]);

        $this->actingAs(User::factory()->guru()->create());
        $all = $this->get(route('guru.analytics.index'))->assertOk();
        $this->assertSame([70, null, 40, null], array_column($all->viewData('operations'), 'accuracy'));
        $this->assertSame([60, 3, 2, 3], [$all->viewData('accuracy'), $all->viewData('sessionCount'), $all->viewData('activeCount'), $all->viewData('rows')->count()]);

        $class = $this->get(route('guru.analytics.index', ['tahun' => 2, 'kelas' => '2 MAWAR']))->assertOk();
        $this->assertSame([60, 1], [$class->viewData('accuracy'), $class->viewData('rows')->count()]);
        $class->assertSee('Badrul')->assertDontSee('Aina');

        $this->get(route('guru.analytics.index', ['tahun' => 3]))->assertOk()->assertSee('Belum ada latihan yang tamat');
    }

    public function test_student_page_lists_wrong_answers(): void
    {
        $murid = User::factory()->create();
        QuizSession::factory()->score(9)->create(['user_id' => $murid])->attempts()->create([
            'question_expression' => '47 + 35', 'correct_answer' => 82, 'student_answer' => 72, 'is_correct' => false,
        ]);
        $guru = User::factory()->guru()->create();

        $this->actingAs($guru)->get(route('guru.analytics.show', $murid))->assertOk()->assertSee('47 + 35 = 82')->assertSee('Murid jawab 72');
        $this->get(route('guru.analytics.show', $guru))->assertNotFound();
        $this->actingAs($murid)->get(route('guru.analytics.show', $murid))->assertRedirect(route('murid.home'));
    }
}
