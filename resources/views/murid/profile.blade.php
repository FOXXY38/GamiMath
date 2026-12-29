<x-murid-layout title="Tahun dan kelas">
    <form method="POST" action="{{ route('murid.profile.update') }}" class="panel mx-auto mt-14 max-w-xl p-6 text-center sm:p-10">
        @csrf @method('PUT')
        <x-penyu mood="gembira" class="swim mx-auto -mt-20 w-40" />
        <h1 class="mt-3 text-4xl">Hai, {{ $user->firstName() }}!</h1>
        <p class="mt-2 text-lg">Beritahu Gami, kamu di tahun dan kelas mana?</p>

        <fieldset class="mt-7">
            <legend class="mx-auto mb-3 text-lg font-bold">Saya Tahun</legend>
            <div class="flex justify-center gap-3 sm:gap-5">
                @foreach ([1, 2, 3] as $year)
                    <label class="grid size-24 cursor-pointer place-items-center rounded-3xl bg-base-200 font-display text-5xl font-extrabold has-checked:bg-secondary has-focus-visible:outline-4 has-focus-visible:outline-offset-2">
                        <input type="radio" name="year_level" value="{{ $year }}" class="sr-only" required @checked((int) old('year_level', $user->year_level) === $year)>{{ $year }}
                    </label>
                @endforeach
            </div>
            <x-field-error name="year_level" />
        </fieldset>

        <div class="mt-7">
            <label for="class_name" class="mb-2 block text-lg font-bold">Nama kelas saya</label>
            <input id="class_name" name="class_name" value="{{ old('class_name', $user->class_name) }}" maxlength="30" required autocomplete="off" placeholder="Contoh: Cempaka" class="input h-14 w-full max-w-xs text-center text-xl uppercase placeholder:normal-case">
            <x-field-error name="class_name" />
        </div>

        <button class="game-btn mt-9 w-full max-w-xs">Jom mula!</button>
    </form>
</x-murid-layout>
