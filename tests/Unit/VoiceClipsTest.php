<?php

namespace Tests\Unit;

use App\Services\MalayNumber;
use App\Services\StandardForm;
use PHPUnit\Framework\TestCase;

/** Setiap ayat yang disebut mesti mempunyai klip, jika tidak murid mendengar ayat yang terputus. */
class VoiceClipsTest extends TestCase
{
    private const ROOT = __DIR__.'/../../';

    /** @var array<string, array<string, array{int, int}>> */
    private array $index;

    /** @var array<string, array{int, int}> */
    private array $clips;

    protected function setUp(): void
    {
        $this->index = json_decode(file_get_contents(self::ROOT.'resources/js/suara.json'), true, flags: JSON_THROW_ON_ERROR);
        $this->clips = $this->index['kata'];
    }

    public function test_every_calculation_step_can_be_spoken(): void
    {
        $form = new StandardForm(new MalayNumber);
        $pairs = [[10000, 9999], [9999, 1], [1000, 1], [5000, 5000], [101, 99], [100, 10]];
        mt_srand(11);
        for ($i = 0; $i < 400; $i++) {
            $pairs[] = [mt_rand(1, 10000), mt_rand(1, 10000)];
            $pairs[] = [mt_rand(1, 100), mt_rand(1, 12)];
        }

        $missing = [];
        foreach ($pairs as [$a, $b]) {
            [$high, $low, $times, $by] = [max($a, $b), min($a, $b), $a % 100 + 1, $b % 100 + 1];
            foreach (["{$a} + {$b}", "{$high} − {$low}", "{$times} × {$by}", ($times * $by)." ÷ {$by}"] as $expression) {
                $solution = $form->solution($expression);
                foreach ([$solution['say'], ...array_column($solution['steps'], 'say')] as $sentence) {
                    $missing += array_fill_keys($this->wordsWithoutClip($sentence), $sentence);
                }
            }
        }

        $this->assertSame([], $missing);
    }

    public function test_fixed_sentences_in_the_pages_can_be_spoken(): void
    {
        $quiz = file_get_contents(self::ROOT.'resources/js/quiz.js');
        $result = file_get_contents(self::ROOT.'resources/views/murid/result.blade.php');
        preg_match("/teach\('(.+?)'\)/", $quiz, $wrong);
        preg_match_all("/'(Kamu [^']+)'/", $result, $rewards);

        $this->assertCount(3, $rewards[1]);
        foreach (['Betul!', $wrong[1], ...$rewards[1]] as $sentence) {
            $this->assertSame([], $this->wordsWithoutClip($sentence), $sentence);
        }
    }

    public function test_every_word_also_has_a_mid_sentence_clip(): void
    {
        $this->assertSame(array_keys($this->index['kata']), array_keys($this->index['sambung']));
    }

    public function test_index_matches_the_recording(): void
    {
        $recording = file_get_contents(self::ROOT.'public/audio/suara.mp3');

        $end = 0;
        foreach ($this->index as $group => $clips) {
            foreach ($clips as $name => [$start, $size]) {
                $this->assertSame($end, $start, "{$group}: {$name}");
                $this->assertGreaterThan(500, $size, "{$group}: {$name}");
                $this->assertSame("\xFF", $recording[$start], "{$group}: {$name}");
                $end = $start + $size;
            }
        }
        $this->assertSame(strlen($recording), $end);
    }

    /** @return list<string> */
    private function wordsWithoutClip(string $sentence): array
    {
        $missing = [];
        foreach (preg_split('/[.!,:]/', str_replace('-', ' ', mb_strtolower($sentence))) as $phrase) {
            $words = preg_split('/\s+/', trim($phrase), flags: PREG_SPLIT_NO_EMPTY);
            while ($words !== []) {
                $size = count($words);
                while ($size > 1 && (! isset($this->clips[implode(' ', array_slice($words, 0, $size))]) || $this->splitsNumber($words, $size))) {
                    $size--;
                }
                $phraseFound = implode(' ', array_splice($words, 0, $size));
                if (! isset($this->clips[$phraseFound])) {
                    $missing[] = $phraseFound;
                }
            }
        }

        return $missing;
    }

    /** Sama seperti splitsNumber dalam resources/js/voice.js. */
    private function splitsNumber(array $words, int $size): bool
    {
        $isNumber = fn (?string $word) => preg_match('/^(sifar|satu|dua|tiga|empat|lima|enam|tujuh|lapan|sembilan|sepuluh|sebelas|seratus|seribu|belas|puluh|ratus|ribu)$/', $word ?? '') === 1;

        return $size > 1 && ! $isNumber($words[0]) && $isNumber($words[$size - 1]) && $isNumber($words[$size] ?? null);
    }
}
