@props(['left' => '', 'right' => ''])
<li class="flex flex-wrap items-center gap-2 text-lg font-bold tabular-nums sm:gap-3">
    <span class="w-7" data-number></span>
    <input type="number" value="{{ $left }}" min="0" max="10000" inputmode="numeric" class="input w-24 text-lg">
    <span class="w-5 text-center font-display text-2xl leading-none" data-symbol></span>
    <input type="number" value="{{ $right }}" min="0" max="10000" inputmode="numeric" class="input w-24 text-lg">
    <span>=</span>
    <output class="min-w-16" data-answer></output>
    <button type="button" class="btn btn-ghost btn-sm ml-auto text-error" data-custom-remove>Buang</button>
</li>
