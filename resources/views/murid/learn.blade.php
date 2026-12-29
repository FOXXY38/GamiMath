<x-murid-layout :title="'Belajar '.$operation->label()">
    <div data-op="{{ $operation->value }}" data-lesson="{{ json_encode($lesson) }}" data-url="{{ route('murid.learn.question', [$operation, 'tahun' => $year]) }}" class="mx-auto max-w-4xl">
        <div class="flex flex-wrap items-center gap-3">
            <a href="{{ route('murid.topics', [$operation, 'tahun' => $year]) }}" class="grid size-12 shrink-0 place-items-center rounded-full bg-white text-xl" aria-label="Kembali ke Pulau {{ $operation->label() }}"><span aria-hidden="true">⬅️</span></a>
            <h1 class="text-2xl sm:text-3xl"><span aria-hidden="true">👣</span> Belajar kira</h1>
            <nav aria-label="Pilih operasi" class="ml-auto flex gap-2">
                @foreach (App\Enums\OperationType::cases() as $option)
                    <a href="{{ route('murid.learn.show', [$option, 'tahun' => $year]) }}" data-op="{{ $option->value }}" aria-label="{{ $option->label() }}" @if ($option === $operation) aria-current="page" @endif
                       @class(['grid size-12 place-items-center rounded-2xl font-display text-3xl leading-none font-bold', 'bg-(--op) text-white' => $option === $operation, 'bg-white text-(--op)' => $option !== $operation])>{{ $option->symbol() }}</a>
                @endforeach
            </nav>
        </div>

        <div class="mt-4 flex items-end justify-between gap-4">
            <div class="mb-3 flex-1 rounded-3xl bg-white px-5 py-3 text-center" aria-live="polite">
                <p class="text-2xl font-bold break-words tabular-nums sm:text-3xl" data-caption-show></p>
                <p class="mt-1" data-caption-say></p>
            </div>
            <x-penyu class="w-24 shrink-0 sm:w-36" data-turtle />
        </div>

        <section class="panel grid gap-5 p-4 sm:gap-8 sm:p-8 md:grid-cols-[1fr_19rem] md:items-center">
            <div class="min-w-0">
                <p class="sr-only" data-expression></p>
                <div class="lz-frame"><div data-board></div></div>
                <div class="dots mt-5" aria-hidden="true" data-dots></div>
            </div>
            <div>
                <div data-keypad><x-pad-kekunci :submit="false" /></div>
                <div data-done hidden class="pop rounded-3xl bg-[#d5f0d9] p-5 text-center">
                    <p class="text-8xl leading-tight" role="img" aria-label="Betul">🥳</p>
                </div>
                <button type="button" class="game-btn is-sun mt-5 w-full" data-new><span aria-hidden="true">🎲</span> Soalan baharu</button>
            </div>
        </section>
    </div>
</x-murid-layout>
