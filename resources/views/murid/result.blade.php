<x-murid-layout title="Keputusan">
    <div data-op="{{ $operation->value }}" class="panel mx-auto mt-14 max-w-3xl p-6 text-center sm:p-10">
        <x-penyu mood="{{ $stars > 1 ? 'gembira' : 'sokong' }}" class="swim mx-auto -mt-20 w-40" />
        <h1 class="sr-only">Keputusan</h1>
        <p class="mt-2 text-7xl" aria-hidden="true">{{ [1 => '💪', 2 => '😄', 3 => '🏆'][$stars] }}</p>

        <div class="mt-3 flex items-end justify-center gap-2" role="img" aria-label="{{ $stars }} daripada 3 bintang">
            @foreach ([1, 2, 3] as $n)
                <x-bintang :filled="$n <= $stars" @class(['star', 'w-28' => $n === 2, 'w-20' => $n !== 2]) style="animation-delay: {{ $n * 160 }}ms" />
            @endforeach
        </div>
        <p class="mt-4 text-3xl font-bold tabular-nums"><span aria-hidden="true">✅</span> <strong>{{ $score }}</strong> / {{ $total }}</p>

        @if ($reward)
            <div data-chest data-say="{{ $reward['level_up'] ? 'Kamu naik tahap!' : (count($newBadges) ? 'Kamu dapat lencana baharu!' : 'Kamu dapat bintang XP!') }}" class="mt-6 rounded-3xl bg-sand p-5">
                <button type="button" data-chest-open hidden class="chest mx-auto block rounded-3xl p-3 text-8xl leading-none" aria-label="Buka peti ganjaran">🎁</button>
                <div data-chest-loot>
                    <p class="font-display text-4xl font-extrabold tabular-nums"><span aria-hidden="true">⭐</span> +<span data-count="{{ $reward['xp'] }}">{{ $reward['xp'] }}</span></p>
                    @if ($reward['daily_bonus'])
                        <p class="mt-1 text-2xl font-bold" aria-label="Termasuk bonus misi harian {{ $reward['daily_bonus'] }} XP"><span aria-hidden="true">🐚🐚🐚 → +{{ $reward['daily_bonus'] }}</span></p>
                    @endif
                    @if ($newBadges->isNotEmpty())
                        <div class="mt-4 flex flex-wrap justify-center gap-5">
                            @foreach ($newBadges as $badge)
                                <figure class="pop"><img src="{{ asset($badge->icon_path) }}" alt="" class="mx-auto h-28"><figcaption class="mt-1 font-bold">{{ $badge->badge_name }}</figcaption></figure>
                            @endforeach
                        </div>
                    @endif
                    <x-bar-tahap :level="$level" class="mt-4 text-left" />
                    @if ($reward['level_up'])<p class="pop mt-3 text-5xl" role="img" aria-label="Naik tahap">⬆️ {{ $level['emoji'] }} 🎉</p>@endif
                </div>
            </div>
        @endif

        <div class="mt-7 flex flex-wrap justify-center gap-4">
            @if ($canReplay)
                <form method="POST" action="{{ route('murid.quiz.start', $quiz['topic_id']) }}">@csrf<button class="game-btn"><span aria-hidden="true">🔁</span> Main lagi</button></form>
            @endif
            <a href="{{ route('murid.home') }}" class="game-btn is-plain"><span aria-hidden="true">🗺️</span> Peta</a>
            <a href="{{ route('murid.leaderboard') }}" class="game-btn is-plain"><span aria-hidden="true">🏆</span> Juara</a>
        </div>

        <h2 class="sr-only">Jawapan kamu</h2>
        <ol class="mt-8 grid gap-2 text-left text-lg sm:grid-cols-2">
            @foreach ($quiz['questions'] as $i => $question)
                @php($given = $quiz['answers'][$i])
                <li @class(['flex items-center gap-3 rounded-xl px-4 py-2.5', 'bg-[#e2f4e4]' => $given['correct'], 'bg-[#fff1d0]' => ! $given['correct']])>
                    <span aria-hidden="true">{{ $given['correct'] ? '✅' : '❌' }}</span>
                    <span>
                        <span class="sr-only">{{ $given['correct'] ? 'Betul:' : 'Belum betul:' }}</span>
                        <strong class="tabular-nums">{{ $question['expression'] }} = {{ $question['answer'] }}</strong>
                        @unless ($given['correct'])<span class="ml-2 line-through"><span class="sr-only">Kamu jawab </span>{{ $given['given'] }}</span>@endunless
                    </span>
                </li>
            @endforeach
        </ol>
    </div>
</x-murid-layout>
