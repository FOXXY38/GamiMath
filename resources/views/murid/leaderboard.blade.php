<x-murid-layout title="Juara kelas">
    <div class="mx-auto max-w-3xl">
        <a href="{{ route('murid.home') }}" class="grid size-12 place-items-center rounded-full bg-white text-xl" aria-label="Kembali ke peta"><span aria-hidden="true">⬅️</span></a>
        <h1 class="mt-4 text-center text-4xl sm:text-5xl"><span aria-hidden="true">🏆</span> Juara kelas</h1>
        <p class="mt-1 text-center text-lg font-bold">Tahun {{ $user->year_level }} · {{ $user->class_name }}</p>

        {{-- Podium: tempat kedua, pertama, ketiga --}}
        <ol class="mt-8 grid grid-cols-3 items-end gap-2 sm:gap-4" aria-label="Tiga teratas">
            @foreach ([1 => 'h-24', 0 => 'h-36', 2 => 'h-16'] as $place => $height)
                <li class="text-center">
                    @if ($row = $rows->get($place))
                        <span class="block text-5xl sm:text-6xl" aria-hidden="true">{{ $row['emoji'] }}</span>
                        <p class="mt-1 line-clamp-2 leading-tight font-bold">{{ $row['user']->firstName() }}</p>
                        <div class="{{ $height }} mt-1 grid place-items-center rounded-t-3xl bg-white text-4xl font-bold"><span aria-label="Tempat {{ $row['rank'] }}">{{ [1 => '🥇', 2 => '🥈', 3 => '🥉'][$row['rank']] ?? $row['rank'] }}</span></div>
                    @endif
                </li>
            @endforeach
        </ol>

        <ol class="panel p-3 sm:p-5">
            @foreach ($rows as $row)
                @php($me = $row['user']->is($user))
                <li @class(['flex items-center gap-3 rounded-2xl px-3 py-2.5 text-lg sm:gap-5', 'bg-secondary font-bold' => $me]) @if ($me) aria-current="true" @endif>
                    <span class="w-8 text-center font-display text-2xl font-bold tabular-nums">{{ $row['rank'] }}</span>
                    <span class="text-3xl" aria-hidden="true">{{ $row['emoji'] }}</span>
                    <span class="min-w-0 flex-1 truncate">{{ $row['user']->name }}@if ($me) <span aria-hidden="true">👈</span><span class="sr-only">(kamu)</span>@endif</span>
                    <span class="hidden tabular-nums sm:inline" aria-label="{{ $row['user']->badges_count }} lencana">🏅 {{ $row['user']->badges_count }}</span>
                    <span class="font-bold tabular-nums" aria-label="{{ $row['user']->xp_points }} XP">⭐ {{ $row['user']->xp_points }}</span>
                </li>
            @endforeach
        </ol>
    </div>
</x-murid-layout>
