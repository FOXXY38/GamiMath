<?php

namespace Tests\Feature;

use App\Models\Topic;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Jadual 4.13, ujian 04. */
class TopicTest extends TestCase
{
    use RefreshDatabase;

    private function valid(array $changes = []): array
    {
        return [
            'title' => 'Tambah hingga 50', 'operation_type' => 'tambah', 'year_level' => 2,
            'min_value' => 1, 'max_value' => 50, 'is_active' => 1, ...$changes,
        ];
    }

    public function test_new_topic_is_saved_and_shown_to_murid(): void
    {
        $guru = User::factory()->guru()->create();
        $this->actingAs($guru)->post(route('guru.topics.store'), $this->valid())->assertRedirect(route('guru.topics.index'));
        $this->assertDatabaseHas('topics', ['title' => 'Tambah hingga 50', 'created_by' => $guru->id, 'max_value' => 50]);
        $this->get(route('guru.topics.index'))->assertOk()->assertSee('Tambah hingga 50');

        $this->actingAs(User::factory()->create())->get(route('murid.topics', 'tambah'))->assertOk()->assertSee('Tambah hingga 50');
    }

    public function test_topic_can_be_edited_hidden_and_deleted(): void
    {
        $topic = Topic::factory()->create();
        $this->actingAs($topic->creator);

        $this->get(route('guru.topics.edit', $topic))->assertOk();
        $this->put(route('guru.topics.update', $topic), $this->valid(['title' => 'Baharu', 'max_value' => 80]))->assertSessionHasNoErrors();
        $this->assertSame(['Baharu', 80], [$topic->fresh()->title, $topic->fresh()->max_value]);

        $this->patch(route('guru.topics.toggle', $topic));
        $this->assertFalse($topic->fresh()->is_active);

        $murid = User::factory()->create();
        $this->actingAs($murid)->get(route('murid.topics', 'tambah'))->assertViewHas('topics', fn ($topics) => $topics->isEmpty());
        $this->post(route('murid.quiz.start', $topic))->assertSessionHas('ralat');

        $this->actingAs($topic->creator)->delete(route('guru.topics.destroy', $topic));
        $this->assertModelMissing($topic);
    }

    public static function invalidRanges(): array
    {
        return [
            'maks kurang daripada min' => [['min_value' => 40, 'max_value' => 20], 'max_value'],
            'melebihi had tahun' => [['year_level' => 1, 'max_value' => 101], 'max_value'],
            'hasil darab melebihi had tahun' => [['operation_type' => 'darab', 'year_level' => 1, 'max_value' => 11], 'max_value'],
            'bahagi dengan sifar' => [['operation_type' => 'bahagi', 'min_value' => 0, 'max_value' => 9], 'min_value'],
            'jumlah mustahil' => [['min_value' => 30, 'max_value' => 50], 'max_value'],
            'terlalu sedikit soalan' => [['operation_type' => 'darab', 'min_value' => 2, 'max_value' => 4], 'max_value'],
            'tahun salah' => [['year_level' => 4], 'year_level'],
            'operasi salah' => [['operation_type' => 'kuasa'], 'operation_type'],
            'tiada nama' => [['title' => ''], 'title'],
        ];
    }

    #[DataProvider('invalidRanges')]
    public function test_invalid_topics_are_rejected(array $changes, string $field): void
    {
        $this->actingAs(User::factory()->guru()->create())
            ->post(route('guru.topics.store'), $this->valid($changes))->assertSessionHasErrors($field);
        $this->assertDatabaseEmpty('topics');
    }

    public function test_every_suggested_range_is_valid(): void
    {
        $this->actingAs(User::factory()->guru()->create());

        foreach (['tambah' => 'jumlah', 'tolak' => 'jumlah', 'darab' => 'sifir', 'bahagi' => 'sifir'] as $operation => $family) {
            foreach (config("gamimath.presets.{$family}") as $year => $levels) {
                foreach ($levels as [$min, $max]) {
                    $this->postJson(route('guru.topics.preview'), [
                        'operation_type' => $operation, 'year_level' => $year, 'min_value' => $min, 'max_value' => $max,
                    ])->assertOk()->assertJsonCount(5, 'questions');
                }
            }
        }
    }
}
