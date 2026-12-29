<x-murid-layout title="Latihan Bebas">
    <a href="{{ route('murid.home') }}" class="inline-flex min-h-11 items-center font-bold underline underline-offset-4">Kembali ke peta</a>

    <form method="POST" action="{{ route('murid.free.start') }}" class="panel mx-auto mt-14 max-w-3xl p-5 text-center sm:mt-16 sm:p-10">
        @csrf
        <x-penyu mood="gembira" class="swim mx-auto -mt-20 w-36 sm:w-40" />
        <h1 class="mt-3 text-4xl sm:text-5xl">Latihan Bebas</h1>
        <p class="mx-auto mt-2 max-w-md text-lg">Cuba sebanyak mana yang kamu suka. Tiada markah, jadi tak mengapa kalau tersilap.</p>

        <fieldset class="mt-6">
            <legend class="mx-auto mb-3 text-lg font-bold">Soalan Tahun</legend>
            <div class="flex justify-center gap-3">
                @foreach ([1, 2, 3] as $option)
                    <label class="grid size-16 cursor-pointer place-items-center rounded-2xl bg-base-200 font-display text-3xl font-extrabold has-checked:bg-secondary has-focus-visible:outline-4 has-focus-visible:outline-offset-2">
                        <input type="radio" name="year_level" value="{{ $option }}" class="sr-only" @checked($year === $option)>{{ $option }}
                    </label>
                @endforeach
            </div>
            <x-field-error name="year_level" />
        </fieldset>

        <h2 class="mt-7 mb-4 font-sans text-lg font-bold">Tekan satu untuk mula</h2>
        <div class="grid grid-cols-2 gap-x-3 gap-y-5 sm:gap-x-4">
            @foreach (App\Enums\OperationType::cases() as $operation)
                <button name="mode" value="{{ $operation->value }}" data-op="{{ $operation->value }}" class="game-btn min-h-16 px-3">
                    <span class="text-3xl leading-none" aria-hidden="true">{{ $operation->symbol() }}</span>{{ $operation->label() }}
                </button>
            @endforeach
            <button name="mode" value="campuran" class="game-btn is-sun col-span-2 min-h-16">Campur semua</button>
        </div>
        <x-field-error name="mode" />
    </form>
</x-murid-layout>
