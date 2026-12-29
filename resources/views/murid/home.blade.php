<x-murid-layout title="Peta pulau">
    <div class="mt-2 flex items-center gap-4 sm:gap-6">
        <x-penyu mood="gembira" class="swim w-28 shrink-0 sm:w-40" />
        <div>
            <h1 class="text-3xl sm:text-5xl">Hai {{ $user->firstName() }}, nak ke pulau mana?</h1>
            <p class="mt-2 text-lg">Pilih satu pulau untuk mula berlatih.</p>
        </div>
    </div>

    <div class="mt-6 grid gap-3 lg:grid-cols-[1.4fr_1fr]">
        <x-bar-tahap :level="$level" />

        {{-- Misi hari ini: satu cengkerang bagi setiap latihan yang tamat --}}
        <div class="flex items-center justify-between gap-3 rounded-3xl bg-white px-4 py-3" role="img" aria-label="Misi hari ini: {{ min($today, $goal) }} daripada {{ $goal }} latihan">
            <div class="flex gap-1 text-4xl" aria-hidden="true">
                @for ($i = 1; $i <= $goal; $i++)<span @class(['opacity-30 grayscale' => $i > $today])>🐚</span>@endfor
            </div>
            <p class="font-display text-xl font-bold" aria-hidden="true">{{ $today >= $goal ? '✅' : '➜' }} 🎁 +{{ config('gamimath.xp.daily_bonus') }}</p>
        </div>
    </div>

    <div class="mt-3 grid grid-cols-2 gap-3">
        <a href="{{ route('murid.badges') }}" class="flex min-h-20 items-center justify-center gap-2 rounded-3xl bg-white px-3 py-2 font-display text-lg font-bold transition-transform hover:-translate-y-1 sm:gap-4 sm:text-2xl">
            <span class="flex -space-x-3">
                @forelse ($badges as $badge)<img src="{{ asset($badge->icon_path) }}" alt="{{ $badge->badge_name }}" class="h-12 sm:h-14">@empty<span class="text-4xl" aria-hidden="true">🏅</span>@endforelse
            </span>
            Lencana
        </a>
        <a href="{{ route('murid.leaderboard') }}" class="flex min-h-20 items-center justify-center gap-2 rounded-3xl bg-white px-3 py-2 font-display text-lg font-bold transition-transform hover:-translate-y-1 sm:gap-4 sm:text-2xl">
            <span class="text-4xl" aria-hidden="true">🏆</span> Juara kelas
        </a>
    </div>

    <nav aria-label="Pilih operasi" class="relative mt-10 grid grid-cols-2 gap-x-3 gap-y-8 lg:mt-16 lg:grid-cols-4">
        {{-- Laluan kembara yang menghubungkan pulau --}}
        <svg class="absolute inset-x-0 top-10 hidden h-48 w-full lg:block" viewBox="0 0 1000 190" preserveAspectRatio="none" aria-hidden="true">
            <path d="M125 70C230 20 270 190 375 140S520 20 625 70s145 120 250 70" fill="none" stroke="#fff" stroke-width="7" stroke-linecap="round" stroke-dasharray="2 20" vector-effect="non-scaling-stroke"/>
        </svg>
        @foreach (App\Enums\OperationType::cases() as $i => $operation)
            <a href="{{ route('murid.topics', $operation) }}" data-op="{{ $operation->value }}" @class(['relative block rounded-3xl text-center', 'lg:translate-y-14' => $i % 2])>
                <x-pulau :operation="$operation" class="w-full" />
                <span class="mt-1 inline-block rounded-full bg-white px-3 py-1.5 font-display text-lg whitespace-nowrap sm:px-5 font-bold text-(--op-dark) sm:text-2xl">Pulau {{ $operation->label() }}</span>
            </a>
        @endforeach
    </nav>

    <a href="{{ route('murid.free.menu') }}" class="mt-9 flex items-center gap-4 rounded-3xl bg-sand p-4 shadow-[0_8px_0_var(--color-sand-deep)] transition-transform hover:-translate-y-1 sm:gap-6 sm:px-8 lg:mt-28">
        <x-pantai class="w-20 shrink-0 sm:w-32" />
        <span class="flex-1">
            <span class="block font-display text-2xl leading-tight font-extrabold sm:text-3xl">Latihan Bebas</span>
            <span class="mt-1 block text-base sm:text-lg">Panaskan badan dahulu. Tiada markah, tiada had masa.</span>
        </span>
        <span class="game-btn is-sun hidden sm:inline-flex" aria-hidden="true">Jom</span>
    </a>
</x-murid-layout>
