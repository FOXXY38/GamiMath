<?php

namespace Tests\Feature;

use App\Models\Badge;
use App\Models\QuizSession;
use App\Models\Topic;
use App\Models\User;
use Database\Seeders\BadgeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Jadual 4.13, ujian 07. */
class RewardTest extends TestCase
{
    use RefreshDatabase;

    private function play(User $user, Topic $topic, int $correct = 10): void
    {
        $this->actingAs($user)->post(route('murid.quiz.start', $topic));
        $quiz = session('latihan');
        foreach ($quiz['questions'] as $i => $question) {
            $this->postJson(route('murid.quiz.answer'), [
                'quiz' => $quiz['id'], 'index' => $i, 'answer' => $question['answer'] + ($i < $correct ? 0 : 1),
            ])->assertOk();
        }
    }

    public function test_finished_session_is_recorded_once_with_xp_and_badges(): void
    {
        $this->seed(BadgeSeeder::class);
        [$murid, $topic] = [User::factory()->create(), Topic::factory()->create()];

        $this->play($murid, $topic, 7);
        $this->get(route('murid.quiz.result'))->assertOk()->assertSee('Langkah Pertama');
        $this->get(route('murid.quiz.result'));

        $session = QuizSession::sole();
        $this->assertSame([10, 7, 70.0, 70], [$session->total_questions, $session->correct_count, $session->score_percentage, $session->xp_earned]);
        $this->assertSame([10, 7], [$session->attempts()->count(), $session->attempts()->where('is_correct', true)->count()]);
        $this->assertSame([70, 1], [$murid->fresh()->xp_points, $murid->fresh()->current_level]);
        $this->assertSame(['Langkah Pertama'], $murid->badges()->pluck('badge_name')->all());
    }

    public function test_perfect_score_daily_mission_and_level_up(): void
    {
        $this->seed(BadgeSeeder::class);
        [$murid, $topic] = [User::factory()->create(), Topic::factory()->create()];

        $this->play($murid, $topic);
        $this->assertSame([120, 2], [$murid->fresh()->xp_points, $murid->fresh()->current_level]);
        $this->assertTrue(session('latihan.reward.level_up'));

        $this->play($murid, $topic);
        $this->play($murid, $topic);
        $this->assertSame(30, session('latihan.reward.daily_bonus'));
        $this->play($murid, $topic);
        $this->assertSame(0, session('latihan.reward.daily_bonus'));

        $this->assertSame(4 * 120 + 30, $murid->fresh()->xp_points);
        $this->assertEqualsCanonicalizing(['Langkah Pertama', 'Penjelajah Laut', 'Wira Tambah'], $murid->badges()->pluck('badge_name')->all());
    }

    public function test_topic_deleted_during_a_quiz_does_not_break_the_result(): void
    {
        [$murid, $topic] = [User::factory()->create(), Topic::factory()->create()];
        $this->actingAs($murid)->post(route('murid.quiz.start', $topic));
        $quiz = session('latihan');
        $topic->delete();

        foreach ($quiz['questions'] as $i => $question) {
            $this->postJson(route('murid.quiz.answer'), ['quiz' => $quiz['id'], 'index' => $i, 'answer' => $question['answer']])->assertOk();
        }
        $this->get(route('murid.quiz.result'))->assertOk();
        $this->assertDatabaseEmpty('quiz_sessions');
    }

    public function test_leaderboard_ranks_classmates_only(): void
    {
        $me = User::factory()->create(['name' => 'Aina', 'xp_points' => 50]);
        User::factory()->create(['name' => 'Badrul', 'xp_points' => 90]);
        User::factory()->create(['name' => 'Chong', 'xp_points' => 50]);
        User::factory()->create(['name' => 'Kelas Lain', 'class_name' => '2 MAWAR', 'xp_points' => 999]);
        User::factory()->guru()->create(['name' => 'Cikgu']);

        $this->actingAs($me)->get(route('murid.leaderboard'))->assertOk()
            ->assertViewHas('rows', fn ($rows) => $rows->map(fn ($row) => [$row['user']->name, $row['rank']])->all() === [['Badrul', 1], ['Aina', 2], ['Chong', 2]]);
    }

    public function test_home_badges_and_stars_show_progress(): void
    {
        $this->seed(BadgeSeeder::class);
        $murid = User::factory()->create(['xp_points' => 5]);
        $topic = Topic::factory()->create();
        QuizSession::factory()->score(5)->create(['user_id' => $murid, 'topic_id' => $topic]);
        QuizSession::factory()->score(9)->create(['user_id' => $murid, 'topic_id' => $topic]);
        $murid->badges()->attach(Badge::first(), ['awarded_at' => now()]);

        $this->actingAs($murid)->get(route('murid.home'))->assertOk()->assertSee('Misi hari ini: 2 daripada 3 latihan')->assertSee('Tahap 1');
        $this->get(route('murid.badges'))->assertOk()->assertSee('Lagenda Gami');
        $this->get(route('murid.topics', 'tambah'))->assertOk()->assertSee('3 daripada 3 bintang');
    }
}
