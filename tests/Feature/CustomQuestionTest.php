<?php

namespace Tests\Feature;

use App\Models\QuizSession;
use App\Models\Topic;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CustomQuestionTest extends TestCase
{
    use RefreshDatabase;

    private function form(array $changes = []): array
    {
        return [
            'title' => 'Soalan cikgu', 'operation_type' => 'tolak', 'year_level' => 2, 'is_active' => 1, 'question_source' => 'sendiri',
            'questions' => [['left' => 52, 'right' => 17], ['left' => '', 'right' => ''], ['left' => 100, 'right' => 1]], ...$changes,
        ];
    }

    public function test_guru_writes_questions_and_murid_answers_them_in_order(): void
    {
        $this->actingAs(User::factory()->guru()->create())->post(route('guru.topics.store'), $this->form())->assertSessionHasNoErrors();
        $topic = Topic::sole();
        $this->assertSame([1, 100], [$topic->min_value, $topic->max_value]);
        $this->get(route('guru.topics.index'))->assertSee('2 soalan sendiri');
        $this->get(route('guru.topics.edit', $topic))->assertOk()->assertSee('value="52"', false);

        $this->actingAs(User::factory()->create())->post(route('murid.quiz.start', $topic));
        $this->assertSame([['expression' => '52 − 17', 'answer' => 35], ['expression' => '100 − 1', 'answer' => 99]], session('latihan.questions'));
        $this->get(route('murid.quiz.show'))->assertOk()->assertSee('1 / 2');
    }

    public function test_editing_replaces_questions_and_can_switch_to_random(): void
    {
        $this->actingAs(User::factory()->guru()->create())->post(route('guru.topics.store'), $this->form());
        $topic = Topic::sole();

        $this->put(route('guru.topics.update', $topic), $this->form(['questions' => [['left' => 9, 'right' => 4]]]))->assertSessionHasNoErrors();
        $this->assertSame([9], $topic->customQuestions()->pluck('left_number')->all());

        $this->put(route('guru.topics.update', $topic), $this->form(['question_source' => 'rawak', 'min_value' => 1, 'max_value' => 50]))->assertSessionHasNoErrors();
        $this->assertFalse($topic->fresh()->usesCustomQuestions());
        $this->assertDatabaseEmpty('custom_questions');
    }

    public static function invalidQuestions(): array
    {
        return [
            'jawapan negatif' => ['tolak', [5, 9], 'questions.0'],
            'ada baki' => ['bahagi', [7, 2], 'questions.0'],
            'bahagi sifar' => ['bahagi', [7, 0], 'questions.0'],
            'melebihi had tahun' => ['darab', [50, 50], 'questions.0'],
            'nombor kedua kosong' => ['tambah', [5, ''], 'questions.0.right'],
        ];
    }

    #[DataProvider('invalidQuestions')]
    public function test_invalid_questions_are_rejected(string $operation, array $numbers, string $field): void
    {
        $form = $this->form(['operation_type' => $operation, 'questions' => [['left' => $numbers[0], 'right' => $numbers[1]]]]);
        $this->actingAs(User::factory()->guru()->create())->from(route('guru.topics.create'));

        $this->followingRedirects()->post(route('guru.topics.store'), $form)->assertOk()->assertSee('role="alert"', false);
        $this->post(route('guru.topics.store'), $form)->assertSessionHasErrors($field);
        $this->assertDatabaseEmpty('topics');
    }

    public function test_at_least_one_and_at_most_twenty_questions(): void
    {
        $this->actingAs(User::factory()->guru()->create());
        $this->post(route('guru.topics.store'), $this->form(['questions' => [['left' => '', 'right' => '']]]))->assertSessionHasErrors('questions');
        $this->post(route('guru.topics.store'), $this->form(['questions' => array_fill(0, 21, ['left' => 5, 'right' => 1])]))->assertSessionHasErrors('questions');
    }

    public function test_answered_topic_keeps_its_records(): void
    {
        $topic = Topic::factory()->create();
        QuizSession::factory()->create(['topic_id' => $topic]);
        $this->actingAs($topic->creator);

        $this->delete(route('guru.topics.destroy', $topic))->assertSessionHas('ralat');
        $this->assertModelExists($topic);
        $change = ['title' => 'Baharu', 'operation_type' => 'tolak', 'year_level' => 2, 'min_value' => 1, 'max_value' => 50, 'is_active' => 1];
        $this->put(route('guru.topics.update', $topic), $change)->assertSessionHasErrors('operation_type');
        $this->put(route('guru.topics.update', $topic), [...$change, 'operation_type' => 'tambah'])->assertSessionHasNoErrors();
    }
}
