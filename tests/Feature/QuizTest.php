<?php

namespace Tests\Feature;

use App\Models\Topic;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Jadual 4.13, ujian 05 dan 06. */
class QuizTest extends TestCase
{
    use RefreshDatabase;

    private function startQuiz(): array
    {
        $this->actingAs(User::factory()->create())
            ->post(route('murid.quiz.start', Topic::factory()->create()))->assertRedirect(route('murid.quiz.show'));

        return session('latihan');
    }

    private function answer(array $quiz, int $index, int $answer)
    {
        return $this->postJson(route('murid.quiz.answer'), ['quiz' => $quiz['id'], 'index' => $index, 'answer' => $answer]);
    }

    public function test_two_sessions_in_a_row_have_different_questions(): void
    {
        $first = $this->startQuiz();
        $this->post(route('murid.quiz.start', $first['topic_id']));
        $this->assertNotSame($first['questions'], session('latihan.questions'));
    }

    public function test_page_shows_the_question_without_revealing_answers(): void
    {
        $quiz = $this->startQuiz();
        $page = $this->get(route('murid.quiz.show'))->assertOk()->assertSee($quiz['questions'][0]['expression']);
        $page->assertDontSee($quiz['questions'][1]['expression']);
        $page->assertDontSee($quiz['questions'][0]['expression'].' = ');
    }

    public function test_feedback_is_immediate_for_right_and_wrong_answers(): void
    {
        $quiz = $this->startQuiz();
        [$first, $second, $third] = $quiz['questions'];

        $this->answer($quiz, 0, $first['answer'])->assertOk()
            ->assertJson(['correct' => true, 'streak' => 1, 'next' => ['index' => 1, 'expression' => $second['expression']]]);
        $this->answer($quiz, 1, $second['answer'] + 1)->assertOk()
            ->assertJson(['correct' => false, 'correct_answer' => $second['answer'], 'given' => $second['answer'] + 1, 'streak' => 0, 'xp' => 10])
            ->assertJsonStructure(['solution' => ['say', 'steps' => [['say', 'show', 'focus', 'write']]]]);

        // Muat semula halaman menyambung pada soalan seterusnya.
        $this->get(route('murid.quiz.show'))->assertSee('3 / 10')->assertSee($third['expression']);
    }

    public function test_double_click_or_old_tab_does_not_count_twice(): void
    {
        $quiz = $this->startQuiz();
        $this->answer($quiz, 0, 1)->assertOk();
        $this->answer($quiz, 0, 1)->assertConflict();
        $this->answer(['id' => 'lama'], 1, 1)->assertConflict();
        $this->assertCount(1, session('latihan.answers'));
    }

    public static function scores(): array
    {
        return [[10, 3], [8, 3], [7, 2], [5, 2], [4, 1], [0, 1]];
    }

    #[DataProvider('scores')]
    public function test_result_shows_score_and_stars(int $score, int $stars): void
    {
        $quiz = $this->startQuiz();
        $this->get(route('murid.quiz.result'))->assertRedirect(route('murid.quiz.show'));

        foreach ($quiz['questions'] as $i => $question) {
            $response = $this->answer($quiz, $i, $question['answer'] + ($i < $score ? 0 : 1));
        }
        $response->assertJson(['next' => null]);

        $this->get(route('murid.quiz.show'))->assertRedirect(route('murid.quiz.result'));
        $this->get(route('murid.quiz.result'))->assertOk()
            ->assertSee("<strong>{$score}</strong> / 10", false)->assertSee("{$stars} daripada 3 bintang");
    }

    public function test_every_fourth_question_offers_four_bubbles(): void
    {
        $quiz = $this->startQuiz();

        foreach ($quiz['questions'] as $i => $question) {
            $this->assertSame(in_array($i, [3, 7], true), isset($question['choices']));
        }
        $this->assertCount(4, array_unique($quiz['questions'][3]['choices']));
        $this->assertContains($quiz['questions'][3]['answer'], $quiz['questions'][3]['choices']);
    }

    public function test_invalid_answers_are_rejected(): void
    {
        $quiz = $this->startQuiz();
        $this->postJson(route('murid.quiz.answer'), ['quiz' => $quiz['id'], 'index' => 0, 'answer' => 'abc'])->assertUnprocessable();
        $this->assertCount(0, session('latihan.answers'));
    }
}
