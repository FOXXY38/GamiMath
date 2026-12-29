<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FreePracticeTest extends TestCase
{
    use RefreshDatabase;

    private function startPractice(string $mode = 'tambah', int $year = 2): array
    {
        $this->actingAs(User::factory()->create())
            ->post(route('murid.free.start'), ['mode' => $mode, 'year_level' => $year])
            ->assertRedirect(route('murid.free.show'));

        return session('latihan_bebas');
    }

    private function answer(array $practice, int $answer)
    {
        return $this->postJson(route('murid.free.answer'), [
            'quiz' => $practice['id'], 'index' => $practice['index'], 'answer' => $answer,
        ]);
    }

    public function test_map_links_to_the_menu_and_no_guru_topic_is_needed(): void
    {
        $this->actingAs(User::factory()->create());
        $this->get(route('murid.home'))->assertOk()->assertSee(route('murid.free.menu'));
        $this->get(route('murid.free.menu'))->assertOk()->assertSee('Campur semua');
        $this->get(route('murid.free.show'))->assertRedirect(route('murid.free.menu'));

        $practice = $this->startPractice();
        $this->assertDatabaseEmpty('topics');
        $this->get(route('murid.free.show'))->assertOk()
            ->assertSee($practice['question']['expression'])
            ->assertDontSee($practice['question']['expression'].' = ');
    }

    public function test_wrong_answer_is_corrected_immediately_and_practice_continues(): void
    {
        $practice = $this->startPractice();
        $question = $practice['question'];

        $this->answer($practice, $question['answer'] + 1)->assertOk()->assertJson([
            'correct' => false,
            'expression' => $question['expression'],
            'correct_answer' => $question['answer'],
            'next' => ['index' => 1, 'expression' => session('latihan_bebas.question.expression')],
        ]);

        $practice = session('latihan_bebas');
        $this->assertNotSame($question['expression'], $practice['question']['expression']);
        $this->answer($practice, $practice['question']['answer'])->assertJson(['correct' => true]);
    }

    public function test_marks_are_never_recorded(): void
    {
        $practice = $this->startPractice('campuran', 1);
        $user = auth()->user()->fresh()->getAttributes();

        // Lebih daripada 10 soalan: latihan ini tiada penghujung.
        for ($i = 0; $i < 25; $i++) {
            $this->answer($practice, $practice['question']['answer'])->assertOk()
                ->assertJsonMissingPath('streak')->assertJsonMissingPath('score');
            $practice = session('latihan_bebas');
        }

        $this->assertSame(['id', 'mode', 'year', 'index', 'question', 'operation'], array_keys($practice));
        $this->assertSame($user, auth()->user()->fresh()->getAttributes());
    }

    public function test_every_mode_works_for_every_year(): void
    {
        foreach (['tambah', 'tolak', 'darab', 'bahagi', 'campuran'] as $mode) {
            foreach ([1, 2, 3] as $year) {
                $practice = $this->startPractice($mode, $year);
                if ($mode !== 'campuran') {
                    $this->assertSame($mode, $practice['operation']);
                }
                $this->assertLessThanOrEqual(config('gamimath.year_ceiling')[$year], $practice['question']['answer']);
            }
        }
    }

    public function test_double_click_and_invalid_input_are_rejected(): void
    {
        $practice = $this->startPractice();
        $this->answer($practice, 1)->assertOk();
        $this->answer($practice, 1)->assertConflict();
        $this->post(route('murid.free.start'), ['mode' => 'kuasa', 'year_level' => 9])->assertSessionHasErrors(['mode', 'year_level']);
    }

    public function test_guru_cannot_open_it(): void
    {
        $this->actingAs(User::factory()->guru()->create())->get(route('murid.free.menu'))->assertRedirect(route('guru.dashboard'));
    }
}
