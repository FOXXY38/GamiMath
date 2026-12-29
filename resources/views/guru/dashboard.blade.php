<x-guru-layout title="Ringkasan">
    <h1 class="text-4xl">Selamat datang, {{ auth()->user()->name }}</h1>
    <p class="mt-2 max-w-2xl text-lg">Murid hanya boleh berlatih topik yang aktif. Petak bertanda "Belum ada" bermaksud murid tahun itu tiada latihan untuk operasi tersebut.</p>

    <section class="mt-8 overflow-x-auto rounded-box bg-base-100 p-2 sm:p-4">
        <table class="table table-fixed text-base">
            <caption class="px-4 pb-3 text-left font-display text-xl font-bold">Topik aktif mengikut tahun</caption>
            <thead>
                <tr class="text-base text-base-content">
                    <th scope="col" class="w-32">Operasi</th>
                    @foreach ([1, 2, 3] as $year)
                        <th scope="col" class="w-32">Tahun {{ $year }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach (App\Enums\OperationType::cases() as $operation)
                    <tr data-op="{{ $operation->value }}">
                        <th scope="row">
                            <span class="inline-grid size-9 place-items-center rounded-lg bg-(--op) font-display text-2xl leading-none font-bold text-white" aria-hidden="true">{{ $operation->symbol() }}</span>
                            <span class="ml-1">{{ $operation->label() }}</span>
                        </th>
                        @foreach ([1, 2, 3] as $year)
                            @php($count = $active->get("{$operation->value}-{$year}", 0))
                            <td>
                                @if ($count)
                                    <a href="{{ route('guru.topics.index', ['operasi' => $operation->value, 'tahun' => $year]) }}" class="block rounded-xl bg-(--op-soft) px-3 py-3 font-bold text-(--op-dark) hover:underline">{{ $count }} aktif</a>
                                @else
                                    <a href="{{ route('guru.topics.create', ['operasi' => $operation->value, 'tahun' => $year]) }}" class="block rounded-xl border-2 border-dashed border-base-300 px-3 py-2.5 hover:border-primary">Belum ada<span class="block text-sm underline">Tambah topik</span></a>
                                @endif
                            </td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
    </section>

    <div class="mt-6 flex flex-wrap gap-3">
        <a href="{{ route('guru.topics.create') }}" class="btn btn-primary">Tambah topik</a>
        <a href="{{ route('guru.topics.index') }}" class="btn">Lihat semua {{ $total }} topik</a>
        <a href="{{ route('guru.analytics.index') }}" class="btn">Lihat prestasi murid</a>
    </div>
</x-guru-layout>
