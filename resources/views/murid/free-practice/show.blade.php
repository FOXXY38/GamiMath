<x-murid-layout title="Latihan Bebas">
    <div data-op="{{ $operation->value }}" data-quiz="{{ $practice['id'] }}" data-index="{{ $practice['index'] }}"
         data-question="{{ json_encode($question) }}" data-answer-url="{{ route('murid.free.answer') }}" class="mx-auto max-w-4xl">

        <div class="flex items-end justify-between gap-3">
            <div class="pb-3">
                <h1 class="text-2xl sm:text-3xl">Latihan Bebas</h1>
                <p>Soalan Tahun {{ $practice['year'] }}</p>
            </div>
            <x-penyu class="-mb-2 w-28 sm:w-36" data-turtle />
        </div>

        <x-kad-soalan :expression="$practice['question']['expression']" :counter="$practice['index'] + 1" />

        <div class="mt-7 flex flex-wrap justify-center gap-4">
            <a href="{{ route('murid.free.menu') }}" class="game-btn is-plain">Tukar latihan</a>
            <a href="{{ route('murid.home') }}" class="game-btn is-plain">Selesai</a>
        </div>
    </div>
</x-murid-layout>
