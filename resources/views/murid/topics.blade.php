<x-murid-layout :title="'Pulau '.$operation->label()">
    <div data-op="{{ $operation->value }}">
        <a href="{{ route('murid.home') }}" class="inline-flex min-h-11 items-center font-bold underline underline-offset-4">Kembali ke peta</a>

        <div class="mt-2 grid items-center gap-8 lg:grid-cols-[22rem_1fr]">
            <div class="text-center">
                <x-pulau :operation="$operation" class="mx-auto w-56 lg:w-full" />
                <h1 class="mt-2 text-4xl sm:text-5xl">Pulau {{ $operation->label() }}</h1>
                <a href="{{ route('murid.learn.show', [$operation, 'tahun' => $year]) }}" class="game-btn is-sun mt-5"><span aria-hidden="true">👣</span> Belajar kira</a>
            </div>

            <section class="panel p-5 sm:p-8">
                <nav aria-label="Pilih tahun" class="mb-6 grid grid-cols-3 gap-2 rounded-2xl bg-base-200 p-1.5">
                    @foreach ([1, 2, 3] as $option)
                        <a href="{{ route('murid.topics', [$operation, 'tahun' => $option]) }}" @if ($year === $option) aria-current="page" @endif
                           @class(['grid min-h-12 place-items-center rounded-xl font-display text-lg font-bold', 'bg-(--op) text-white' => $year === $option, 'hover:bg-white' => $year !== $option])>Tahun {{ $option }}</a>
                    @endforeach
                </nav>

                @forelse ($topics as $topic)
                    <form method="POST" action="{{ route('murid.quiz.start', $topic) }}" class="flex flex-wrap items-center justify-between gap-4 rounded-2xl bg-(--op-soft) p-4 not-last:mb-4 sm:px-6">
                        @csrf
                        @php($stars = $best->has($topic->id) ? App\Models\QuizSession::starsFor((float) $best[$topic->id]) : 0)
                        <div class="min-w-40 flex-1">
                            <h2 class="text-2xl break-words text-(--op-dark)">{{ $topic->title }}@if ($topic->usesCustomQuestions())<span class="ml-2" role="img" aria-label="Soalan daripada cikgu">🧑‍🏫</span>@endif</h2>
                            <p class="mt-1 flex gap-0.5" role="img" aria-label="{{ $stars }} daripada 3 bintang">
                                @foreach ([1, 2, 3] as $n)<x-bintang :filled="$n <= $stars" class="w-7" />@endforeach
                            </p>
                        </div>
                        <button class="game-btn" aria-label="Main {{ $topic->title }}"><span aria-hidden="true">▶</span> Main</button>
                    </form>
                @empty
                    <div class="py-6 text-center">
                        <x-penyu mood="sokong" class="mx-auto w-32" />
                        <p class="mt-4 text-lg">Belum ada latihan Tahun {{ $year }} di pulau ini. Cuba tahun lain atau pulau lain dahulu.</p>
                    </div>
                @endforelse
            </section>
        </div>
    </div>
</x-murid-layout>
