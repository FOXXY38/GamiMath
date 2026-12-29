<x-guru-layout title="Analitik">
    <h1 class="text-4xl">Prestasi murid</h1>
    <p class="mt-2 max-w-2xl text-lg">Dikira daripada latihan yang tamat. Latihan Bebas dan Belajar kira tidak direkodkan.</p>

    <form method="GET" class="mt-7 flex flex-wrap items-end gap-3">
        <label class="grid gap-1 font-bold">Tahun
            <select name="tahun" class="select w-36 text-base font-normal" onchange="this.form.submit()">
                <option value="">Semua</option>
                @foreach ([1, 2, 3] as $option)
                    <option value="{{ $option }}" @selected($year === $option)>Tahun {{ $option }}</option>
                @endforeach
            </select>
        </label>
        <label class="grid gap-1 font-bold">Kelas
            <select name="kelas" class="select w-44 text-base font-normal" onchange="this.form.submit()">
                <option value="">Semua</option>
                @foreach ($classes as $option)
                    <option value="{{ $option }}" @selected($class === $option)>{{ $option }}</option>
                @endforeach
            </select>
        </label>
        <noscript><button class="btn">Tapis</button></noscript>
        @if ($year || $class)<a href="{{ route('guru.analytics.index') }}" class="btn btn-ghost">Kosongkan tapisan</a>@endif
    </form>

    @if ($sessionCount === 0)
        <div class="mt-6 rounded-box bg-base-100 p-10 text-center">
            <x-penyu class="mx-auto w-32" />
            <p class="mt-4 text-lg">Belum ada latihan yang tamat{{ $year || $class ? ' untuk tapisan ini' : '' }}. Markah muncul di sini selepas murid menghabiskan satu set soalan.</p>
        </div>
    @else
        <dl class="mt-6 grid gap-4 sm:grid-cols-3">
            <x-angka label="Jawapan betul" :value="$accuracy.'%'" />
            <x-angka label="Latihan tamat" :value="$sessionCount" />
            <x-angka label="Murid yang berlatih" :value="$activeCount.' / '.$rows->count()" />
        </dl>

        <section class="mt-6 rounded-box bg-base-100 p-5 sm:p-6">
            <h2 class="mb-5 text-xl">Penguasaan mengikut operasi</h2>
            <x-bar-penguasaan :operations="$operations" />
        </section>

        <section class="mt-6 overflow-x-auto rounded-box bg-base-100 p-2 sm:p-4">
            <table class="table text-base">
                <caption class="px-4 pb-3 text-left font-display text-xl font-bold">Setiap murid</caption>
                <thead>
                    <tr class="text-base text-base-content">
                        <th scope="col">Murid</th>
                        <th scope="col">Kelas</th>
                        <th scope="col" class="text-right">Latihan</th>
                        @foreach (App\Enums\OperationType::cases() as $operation)<th scope="col" class="text-right">{{ $operation->label() }}</th>@endforeach
                        <th scope="col" class="text-right">Semua</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rows as $row)
                        <tr>
                            <th scope="row"><a href="{{ route('guru.analytics.show', $row['user']) }}" class="font-bold underline underline-offset-4">{{ $row['user']->name }}</a></th>
                            <td class="whitespace-nowrap">{{ $row['user']->year_level ? "{$row['user']->year_level} {$row['user']->class_name}" : 'Belum diisi' }}</td>
                            <td class="text-right tabular-nums">{{ $row['sessions'] }}</td>
                            @foreach ($row['operations'] as $cell)
                                {{-- Bawah 50% ditandakan supaya guru tahu siapa perlu dibantu. --}}
                                <td @class(['text-right tabular-nums', 'bg-[#fff1d0] font-bold' => $cell['accuracy'] !== null && $cell['accuracy'] < 50])>{{ $cell['accuracy'] === null ? '–' : ($cell['accuracy'] < 50 ? '⚠ ' : '').$cell['accuracy'].'%' }}</td>
                            @endforeach
                            <td class="text-right font-bold tabular-nums">{{ $row['accuracy'] === null ? '–' : $row['accuracy'].'%' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <p class="px-4 pt-3 text-sm">⚠ bermaksud kurang daripada 50% betul. Murid ini mungkin perlu bimbingan bagi operasi tersebut.</p>
        </section>

        <section class="mt-6 overflow-x-auto rounded-box bg-base-100 p-2 sm:p-4">
            <table class="table text-base">
                <caption class="px-4 pb-3 text-left font-display text-xl font-bold">Latihan terkini</caption>
                <thead><tr class="text-base text-base-content"><th scope="col">Masa</th><th scope="col">Murid</th><th scope="col">Topik</th><th scope="col" class="text-right">Markah</th></tr></thead>
                <tbody>
                    @foreach ($recent as $session)
                        <tr>
                            <td class="whitespace-nowrap tabular-nums">{{ $session->completed_at->format('d/m/Y H:i') }}</td>
                            <td>{{ $session->user->name }}</td>
                            <td>{{ $session->topic->title }}</td>
                            <td class="text-right tabular-nums">{{ $session->correct_count }} / {{ $session->total_questions }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </section>
    @endif
</x-guru-layout>
