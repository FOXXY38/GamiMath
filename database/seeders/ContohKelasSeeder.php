<?php

namespace Database\Seeders;

use App\Enums\OperationType;
use App\Models\Topic;
use App\Models\User;
use App\Services\MathQuestionGenerator;
use App\Services\RewardService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * Murid rekaan dalam kelas Murid Demo, supaya papan pendahulu dan analitik boleh
 * ditunjukkan. Tidak dijalankan secara automatik dan tidak menambah rekod dua kali.
 */
class ContohKelasSeeder extends Seeder
{
    public function run(RewardService $rewards): void
    {
        $demo = User::where('email', 'murid.demo@gamimath.test')->sole();
        $topics = Topic::where('is_active', true)->where('question_source', 'rawak')->get()->groupBy('operation_type.value');
        $students = ['Aiman (contoh)' => 9, 'Balqis (contoh)' => 8, 'Chong (contoh)' => 7, 'Devi (contoh)' => 6, 'Ehsan (contoh)' => 4, 'Farah (contoh)' => 8];

        foreach (array_keys($students) as $order => $name) {
            $student = User::firstOrCreate(['email' => 'contoh'.($order + 1).'@gamimath.test'], [
                'name' => $name, 'year_level' => $demo->year_level ?? 2, 'class_name' => $demo->class_name ?? 'CEMPAKA',
            ]);

            if (! $student->wasRecentlyCreated) {
                continue;
            }

            foreach (OperationType::cases() as $day => $operation) {
                if (! $topic = $topics->get($operation->value)?->first()) {
                    continue;
                }

                Carbon::setTestNow(now()->subDays(4 - $day));
                $rewards->complete($student->refresh(), $this->quiz($topic, max(1, $students[$name] - $day)));
                Carbon::setTestNow();
            }
        }
    }

    private function quiz(Topic $topic, int $correct): array
    {
        $questions = app(MathQuestionGenerator::class)->questionsFor($topic);

        return [
            'topic_id' => $topic->id,
            'questions' => $questions,
            'answers' => array_map(fn (array $question, int $index) => [
                'given' => $question['answer'] + ($index < $correct ? 0 : 1),
                'correct' => $index < $correct,
            ], $questions, array_keys($questions)),
        ];
    }
}
