@php($total = count($quiz['questions']))
<x-murid-layout :title="$quiz['title']">
    <div data-op="{{ $operation->value }}" data-quiz="{{ $quiz['id'] }}" data-index="{{ $index }}" data-total="{{ $total }}" data-question="{{ json_encode($question) }}"
         data-answer-url="{{ route('murid.quiz.answer') }}" data-result-url="{{ route('murid.quiz.result') }}" class="mx-auto max-w-4xl">

        <div class="flex items-center justify-between gap-3 font-bold">
            <a href="{{ route('murid.topics', [$operation, 'tahun' => $quiz['year']]) }}" class="grid size-12 shrink-0 place-items-center rounded-full bg-white text-xl" aria-label="Berhenti" title="Berhenti"><span aria-hidden="true">✖️</span></a>
            <p class="min-w-0 flex-1 truncate">{{ $quiz['title'] }}</p>
            <p class="min-w-16 text-right text-xl" data-streak aria-label="Betul berturut-turut">@if ($streak >= 2)🔥 × {{ $streak }}@endif</p>
            <p class="rounded-full bg-white px-4 py-2 text-xl tabular-nums" aria-label="XP"><span aria-hidden="true">⭐</span> <span data-xp>{{ $xp }}</span></p>
        </div>

        {{-- Gami berenang ke pulau bendera, satu langkah bagi setiap soalan --}}
        <div class="mt-7 mb-4 ml-7 flex items-end gap-3 sm:mt-9 sm:mb-6">
            <div class="relative h-5 flex-1 rounded-full bg-white" role="progressbar" aria-label="Soalan dijawab" aria-valuemin="0" aria-valuemax="{{ $total }}" aria-valuenow="{{ $index }}" data-progress>
                <div class="h-full rounded-full bg-(--op) transition-[width] duration-500" style="width: {{ $index / $total * 100 }}%" data-progress-fill></div>
                <div class="absolute bottom-1 -translate-x-1/2 transition-[left] duration-500" style="left: {{ $index / $total * 100 }}%" data-progress-turtle>
                    <x-penyu class="w-16" data-turtle />
                </div>
            </div>
            <svg viewBox="0 0 50 60" class="w-10 shrink-0" aria-hidden="true"><path d="M10 56V6" stroke="#7a4a24" stroke-width="6" stroke-linecap="round"/><path d="M13 6 46 17 13 30z" fill="#ffc93c"/></svg>
        </div>

        <x-kad-soalan :expression="$question['expression']" :counter="($index + 1).' / '.$total" />
    </div>
</x-murid-layout>
