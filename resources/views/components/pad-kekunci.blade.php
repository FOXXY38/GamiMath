@props(['submit' => true])
<div class="grid grid-cols-3 gap-x-3 gap-y-3.5 sm:gap-y-4">
    @foreach ([1, 2, 3, 4, 5, 6, 7, 8, 9] as $digit)
        <button type="button" class="game-btn is-plain text-3xl" data-key="{{ $digit }}">{{ $digit }}</button>
    @endforeach
    @if ($submit)
        <button type="button" class="game-btn is-plain px-1 text-3xl" data-key="padam" aria-label="Padam">⌫</button>
        <button type="button" class="game-btn is-plain text-3xl" data-key="0">0</button>
        <button type="button" class="game-btn px-1 text-3xl" data-key="hantar" aria-label="Semak jawapan" disabled>✔</button>
    @else
        <button type="button" class="game-btn is-plain col-start-2 text-3xl" data-key="0">0</button>
    @endif
</div>
