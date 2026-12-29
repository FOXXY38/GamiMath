@props(['title'])
@php
    $links = [
        ['guru.dashboard', 'guru.dashboard', 'Ringkasan'],
        ['guru.topics.index', 'guru.topics.*', 'Topik DSKP'],
        ['guru.analytics.index', 'guru.analytics.*', 'Analitik'],
    ];
@endphp
<x-base :title="$title" class="bg-base-200">
    <div class="lg:grid lg:min-h-dvh lg:grid-cols-[16rem_1fr]">
        <aside class="flex flex-wrap items-center gap-x-4 gap-y-2 bg-primary px-4 py-3 text-primary-content lg:sticky lg:top-0 lg:h-dvh lg:flex-col lg:items-stretch lg:gap-8 lg:p-6">
            <a href="{{ route('guru.dashboard') }}" class="rounded-lg"><x-logo class="text-2xl" /></a>
            <nav aria-label="Menu guru" class="order-last flex w-full gap-1 lg:order-none lg:flex-col">
                @foreach ($links as [$route, $pattern, $label])
                    @php($current = request()->routeIs($pattern))
                    <a href="{{ route($route) }}" @if ($current) aria-current="page" @endif
                       @class(['rounded-xl px-4 py-2.5 font-bold', 'bg-white text-primary' => $current, 'hover:bg-white/15' => ! $current])>{{ $label }}</a>
                @endforeach
            </nav>
            <div class="ml-auto flex items-center gap-3 lg:ml-0 lg:mt-auto lg:block">
                <p class="hidden truncate font-bold sm:block">{{ auth()->user()->name }}</p>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="min-h-11 cursor-pointer underline underline-offset-4">Log keluar</button>
                </form>
            </div>
        </aside>
        <main class="mx-auto w-full max-w-5xl px-4 py-8 sm:px-8 lg:py-12">
            <x-flash />
            {{ $slot }}
        </main>
    </div>
</x-base>
