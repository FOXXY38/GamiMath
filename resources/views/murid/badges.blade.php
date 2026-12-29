<x-murid-layout title="Lencana">
    <a href="{{ route('murid.home') }}" class="grid size-12 place-items-center rounded-full bg-white text-xl" aria-label="Kembali ke peta"><span aria-hidden="true">⬅️</span></a>
    <h1 class="mt-4 text-4xl sm:text-5xl"><span aria-hidden="true">🏅</span> Lencana saya</h1>

    <x-bar-tahap :level="$level" class="mt-6" />

    <ol class="mt-3 grid grid-cols-5 gap-2 rounded-3xl bg-white p-4 text-center sm:grid-cols-10" aria-label="Haiwan laut yang dibuka">
        @foreach ($levels as $i => [$needed, $emoji, $name])
            @php($open = $level['xp'] >= $needed)
            <li aria-label="Tahap {{ $i + 1 }}, {{ $name }}{{ $open ? ', sudah dibuka' : ", perlu {$needed} XP" }}">
                <span @class(['block text-4xl', 'opacity-30 grayscale' => ! $open]) aria-hidden="true">{{ $emoji }}</span>
                <span class="text-sm font-bold tabular-nums" aria-hidden="true">{{ $needed }}</span>
            </li>
        @endforeach
    </ol>

    <ul class="mt-6 grid grid-cols-2 gap-4 lg:grid-cols-4">
        @foreach ($badges as $badge)
            @php($has = in_array($badge->id, $owned, true))
            @php($xp = $badge->operation_type ? ($xpByOperation[$badge->operation_type->value] ?? 0) : $level['xp'])
            <li class="panel flex flex-col items-center p-4 text-center">
                <img src="{{ asset($badge->icon_path) }}" alt="" @class(['h-28 sm:h-32', 'opacity-35 grayscale' => ! $has])>
                <h2 class="mt-3 text-xl">{{ $badge->badge_name }}</h2>
                <p class="mt-1 text-sm">{{ $badge->description }}</p>
                @if ($has)
                    <p class="mt-auto pt-3 text-2xl" role="img" aria-label="Sudah diperoleh">✅</p>
                @else
                    <div class="mt-auto w-full pt-3">
                        <div class="h-4 overflow-hidden rounded-full bg-base-200"><div class="h-full rounded-full bg-secondary" style="width: {{ min(100, intdiv($xp * 100, $badge->xp_threshold)) }}%"></div></div>
                        <p class="mt-1 text-sm font-bold tabular-nums">⭐ {{ min($xp, $badge->xp_threshold) }} / {{ $badge->xp_threshold }}</p>
                    </div>
                @endif
            </li>
        @endforeach
    </ul>
</x-murid-layout>
