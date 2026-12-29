<x-guru-layout title="Topik DSKP">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-4xl">Topik DSKP</h1>
            <p class="mt-2 text-lg">Jana soalan rawak daripada julat nombor, atau tulis soalan anda sendiri.</p>
        </div>
        <a href="{{ route('guru.topics.create', array_filter(['operasi' => $operation?->value, 'tahun' => $year])) }}" class="btn btn-primary">Tambah topik</a>
    </div>

    <form method="GET" class="mt-7 flex flex-wrap items-end gap-3">
        <label class="grid gap-1 font-bold">Operasi
            <select name="operasi" class="select w-44 text-base font-normal" onchange="this.form.submit()">
                <option value="">Semua</option>
                @foreach (App\Enums\OperationType::cases() as $case)
                    <option value="{{ $case->value }}" @selected($operation === $case)>{{ $case->label() }}</option>
                @endforeach
            </select>
        </label>
        <label class="grid gap-1 font-bold">Tahun
            <select name="tahun" class="select w-36 text-base font-normal" onchange="this.form.submit()">
                <option value="">Semua</option>
                @foreach ([1, 2, 3] as $option)
                    <option value="{{ $option }}" @selected($year === $option)>Tahun {{ $option }}</option>
                @endforeach
            </select>
        </label>
        <noscript><button class="btn">Tapis</button></noscript>
        @if ($operation || $year)
            <a href="{{ route('guru.topics.index') }}" class="btn btn-ghost">Kosongkan tapisan</a>
        @endif
    </form>

    @if ($topics->isEmpty())
        <div class="mt-6 rounded-box bg-base-100 p-10 text-center">
            <x-penyu class="mx-auto w-32" />
            <p class="mt-4 text-lg">Tiada topik {{ $operation || $year ? 'untuk tapisan ini' : 'lagi' }}. Tambah satu supaya murid boleh mula berlatih.</p>
        </div>
    @else
        <ul class="mt-6 grid gap-3">
            @foreach ($topics as $topic)
                <li data-op="{{ $topic->operation_type->value }}" class="flex flex-wrap items-center gap-x-5 gap-y-3 rounded-box bg-base-100 p-4">
                    <span class="grid size-14 shrink-0 place-items-center rounded-xl bg-(--op) font-display text-4xl leading-none font-bold text-white" aria-hidden="true">{{ $topic->operation_type->symbol() }}</span>
                    <div class="min-w-48 flex-1">
                        <h2 class="text-xl break-words">{{ $topic->title }}</h2>
                        <p>{{ $topic->operation_type->label() }} · Tahun {{ $topic->year_level }} · {{ $topic->usesCustomQuestions() ? "{$topic->custom_questions_count} soalan sendiri" : "julat {$topic->min_value} hingga {$topic->max_value}" }}</p>
                        <p class="text-sm">Dicipta oleh {{ $topic->creator->name }}</p>
                    </div>
                    <form method="POST" action="{{ route('guru.topics.toggle', $topic) }}">
                        @csrf @method('PATCH')
                        <label class="flex min-h-11 cursor-pointer items-center gap-2 font-bold">
                            <input type="checkbox" class="toggle toggle-success" @checked($topic->is_active) onchange="this.form.submit()" aria-label="Aktifkan topik {{ $topic->title }}">
                            <span class="w-20">{{ $topic->is_active ? 'Aktif' : 'Tidak aktif' }}</span>
                        </label>
                    </form>
                    <div class="flex gap-2">
                        <a href="{{ route('guru.topics.edit', $topic) }}" class="btn" aria-label="Ubah {{ $topic->title }}">Ubah</a>
                        <button type="button" class="btn btn-ghost text-error" data-open-dialog="padam-{{ $topic->id }}" aria-label="Padam {{ $topic->title }}">Padam</button>
                    </div>
                    <dialog id="padam-{{ $topic->id }}" class="modal" aria-labelledby="padam-tajuk-{{ $topic->id }}">
                        <div class="modal-box">
                            <h3 id="padam-tajuk-{{ $topic->id }}" class="text-2xl">Padam "{{ $topic->title }}"?</h3>
                            <p class="mt-3">Topik ini akan dipadam terus dan tidak boleh dikembalikan. Untuk menyembunyikannya sementara sahaja, matikan suis Aktif.</p>
                            <div class="modal-action">
                                <form method="dialog"><button class="btn">Batal</button></form>
                                <form method="POST" action="{{ route('guru.topics.destroy', $topic) }}">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-error">Padam topik</button>
                                </form>
                            </div>
                        </div>
                    </dialog>
                </li>
            @endforeach
        </ul>
    @endif
</x-guru-layout>
