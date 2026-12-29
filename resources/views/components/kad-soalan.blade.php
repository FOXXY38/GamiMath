@props(['expression', 'counter'])
{{-- Papan bentuk lazim, pad kekunci, gelembung dan maklum balas. Digunakan oleh kuiz dan Latihan Bebas; lihat quiz.js. --}}
<section class="panel grid gap-4 p-4 sm:gap-8 sm:p-8 md:grid-cols-[1fr_19rem] md:items-center">
    <div class="min-w-0 text-center">
        <p class="font-display text-xl font-bold" data-counter>{{ $counter }}</p>
        <p class="sr-only" data-expression>{{ $expression }}</p>
        <div class="lz-frame mt-1"><div data-board></div></div>
        <div data-caption hidden class="mt-3 rounded-2xl bg-base-200 px-3 py-2">
            <p class="text-2xl font-bold break-words tabular-nums" data-caption-show></p>
            <p class="mt-0.5 text-sm" data-caption-say></p>
        </div>
        {{ $slot }}
    </div>

    {{-- Pada telefon, maklum balas melekat di bawah skrin supaya butang seterusnya sentiasa kelihatan. --}}
    <div class="max-md:min-h-28">
        <div data-keypad>
            <x-pad-kekunci />
        </div>

        <div data-bubbles hidden role="group" aria-label="Pilih jawapan" class="mx-auto grid max-w-72 grid-cols-2 gap-5 py-2"></div>

        <div data-feedback hidden class="pop rounded-3xl p-5 text-center max-md:fixed max-md:inset-x-3 max-md:bottom-3 max-md:z-30 max-md:flex max-md:items-center max-md:gap-3 max-md:p-3 max-md:shadow-[0_0_0_4px_#fff,0_10px_30px_rgb(18_52_59/0.35)]">
            <p class="sr-only" aria-live="assertive" data-feedback-status></p>
            <p class="text-6xl leading-tight md:text-8xl" aria-hidden="true" data-feedback-emoji></p>
            <p class="text-2xl font-bold tabular-nums md:mt-2 md:text-3xl" aria-hidden="true"><span data-feedback-mark></span> <span data-feedback-given></span></p>
            <div class="grid flex-1 grid-cols-[2fr_3fr] gap-3 md:mt-5 md:grid-cols-[1fr_2fr]">
                <button type="button" class="game-btn is-plain px-2 text-3xl" data-teach aria-label="Tunjuk cara kira" title="Tunjuk cara kira">👣</button>
                <button type="button" class="game-btn is-sun text-3xl" data-next aria-label="Soalan seterusnya">➡️</button>
            </div>
        </div>
        <p role="alert" class="mt-4 text-center font-bold text-error" data-quiz-error hidden>Jawapan belum dihantar. Semak internet, kemudian cuba lagi.</p>
    </div>
</section>
