@props(['title'])
<x-base :title="$title" class="sea">
    <header class="mx-auto flex max-w-6xl items-center justify-between gap-3 px-4 py-4">
        <a href="{{ route('murid.home') }}" class="rounded-xl" aria-label="GamiMath, kembali ke peta"><x-logo class="text-xl sm:text-3xl" /></a>
        <div class="flex items-center gap-1.5 sm:gap-2">
            <button type="button" class="toggle-sound" data-toggle-voice="{{ asset('audio/suara.mp3') }}?v={{ filemtime(public_path('audio/suara.mp3')) }}" aria-pressed="true" aria-label="Suara" title="Suara"><span aria-hidden="true">🔊</span></button>
            <button type="button" class="toggle-sound" data-toggle-music="{{ asset('audio/muzik-santai.mp3') }}" aria-pressed="true" aria-label="Muzik" title="Muzik"><span aria-hidden="true">🎵</span></button>
            @if (auth()->user()->hasCompleteProfile())
                <a href="{{ route('murid.profile.edit') }}" class="hidden min-h-12 items-center rounded-full bg-white px-4 font-bold sm:flex" aria-label="Tukar tahun atau kelas. Sekarang Tahun {{ auth()->user()->year_level }}, {{ auth()->user()->class_name }}">
                    <span class="max-w-48 truncate">{{ auth()->user()->firstName() }}</span><span class="whitespace-nowrap">&nbsp;· Tahun {{ auth()->user()->year_level }}</span>
                </a>
            @endif
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="grid size-12 cursor-pointer place-items-center rounded-full bg-white text-xl" aria-label="Keluar" title="Keluar"><span aria-hidden="true">🚪</span></button>
            </form>
        </div>
    </header>
    <main class="mx-auto max-w-6xl px-4 pb-16">
        <x-flash />
        {{ $slot }}
    </main>
</x-base>
