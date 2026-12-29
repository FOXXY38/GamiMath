@props(['level'])
{{-- Tahap semasa, bar XP dan haiwan laut seterusnya --}}
<div {{ $attributes->class('flex items-center gap-3 rounded-3xl bg-white px-4 py-3') }} role="group" aria-label="Tahap {{ $level['level'] }}, {{ $level['name'] }}, {{ $level['xp'] }} XP">
    <span class="text-4xl sm:text-5xl" aria-hidden="true">{{ $level['emoji'] }}</span>
    <div class="flex-1">
        <p class="flex justify-between gap-2 font-display text-lg font-bold tabular-nums"><span>Tahap {{ $level['level'] }}</span><span><span aria-hidden="true">⭐</span> {{ $level['xp'] }}@if ($level['needed']) / {{ $level['needed'] }}@endif</span></p>
        <div class="mt-1 h-5 overflow-hidden rounded-full bg-base-200"><div class="h-full rounded-full bg-secondary" style="width: {{ max(4, $level['percent']) }}%"></div></div>
    </div>
    @if ($level['next'])<span class="text-4xl opacity-40 grayscale sm:text-5xl" aria-hidden="true">{{ $level['next'] }}</span>@endif
</div>
