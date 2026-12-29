@php
    use App\Enums\OperationType;
    $selected = old('operation_type', $topic->operation_type->value);
    $year = (int) old('year_level', $topic->year_level);
    $source = old('question_source', $topic->question_source->value);
    $rows = old('questions', $topic->customQuestions->map(fn ($question) => ['left' => $question->left_number, 'right' => $question->right_number])->all());
@endphp
<x-guru-layout :title="$topic->exists ? 'Ubah topik' : 'Tambah topik'">
    <a href="{{ route('guru.topics.index') }}" class="underline underline-offset-4">Kembali ke senarai topik</a>
    <h1 class="mt-3 text-4xl">{{ $topic->exists ? 'Ubah topik' : 'Tambah topik' }}</h1>

    <form method="POST" action="{{ $topic->exists ? route('guru.topics.update', $topic) : route('guru.topics.store') }}"
          data-topic-form data-preview-url="{{ route('guru.topics.preview') }}" data-op="{{ $selected }}"
          class="mt-7 grid items-start gap-6 lg:grid-cols-[1fr_18rem]">
        @csrf
        @if ($topic->exists) @method('PUT') @endif

        <div class="grid gap-7 rounded-box bg-base-100 p-5 sm:p-8">
            <fieldset>
                <legend class="mb-2 font-bold">Operasi</legend>
                <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                    @foreach (OperationType::cases() as $case)
                        <label data-op="{{ $case->value }}" class="flex cursor-pointer items-center justify-center gap-2 rounded-xl border-2 border-base-300 py-3 font-bold has-checked:border-(--op) has-checked:bg-(--op) has-checked:text-white has-focus-visible:outline-4 has-focus-visible:outline-offset-2">
                            <input type="radio" name="operation_type" value="{{ $case->value }}" class="sr-only" data-symbol="{{ $case->symbol() }}" data-hint="{{ $case->rangeHint() }}" data-family="{{ $case->isTimesTable() ? 'sifir' : 'jumlah' }}" @checked($selected === $case->value)>
                            <span class="font-display text-2xl leading-none" aria-hidden="true">{{ $case->symbol() }}</span>{{ $case->label() }}
                        </label>
                    @endforeach
                </div>
                <x-field-error name="operation_type" />
            </fieldset>

            <fieldset>
                <legend class="mb-2 font-bold">Tahun</legend>
                <div class="grid grid-cols-3 gap-3">
                    @foreach ([1, 2, 3] as $option)
                        <label class="cursor-pointer rounded-xl border-2 border-base-300 py-3 text-center font-bold has-checked:border-primary has-checked:bg-primary has-checked:text-white has-focus-visible:outline-4 has-focus-visible:outline-offset-2">
                            <input type="radio" name="year_level" value="{{ $option }}" class="sr-only" @checked($year === $option)>Tahun {{ $option }}
                        </label>
                    @endforeach
                </div>
                <x-field-error name="year_level" />
            </fieldset>

            <div>
                <label for="title" class="mb-2 block font-bold">Nama topik</label>
                <input id="title" name="title" value="{{ old('title', $topic->title) }}" maxlength="100" required class="input w-full text-base" placeholder="Contoh: Tambah hingga 50">
                <x-field-error name="title" />
            </div>

            <fieldset>
                <legend class="mb-2 font-bold">Soalan</legend>
                <div class="grid gap-3 sm:grid-cols-2">
                    @foreach (['rawak' => ['Jana secara rawak', 'Tetapkan julat nombor sahaja.'], 'sendiri' => ['Tulis soalan sendiri', 'Pilih setiap nombor. Murid menjawab ikut susunan anda.']] as $value => [$label, $help])
                        <label class="cursor-pointer rounded-xl border-2 border-base-300 px-4 py-3 has-checked:border-primary has-checked:bg-primary has-checked:text-white has-focus-visible:outline-4 has-focus-visible:outline-offset-2">
                            <input type="radio" name="question_source" value="{{ $value }}" class="sr-only" @checked($source === $value)>
                            <span class="block font-bold">{{ $label }}</span><span class="block text-sm">{{ $help }}</span>
                        </label>
                    @endforeach
                </div>
                <x-field-error name="question_source" />
            </fieldset>

            <fieldset data-source="sendiri" hidden>
                <legend class="mb-2 font-bold">Soalan saya</legend>
                <ol class="grid gap-3" data-custom-list data-max="{{ config('gamimath.custom_questions_max') }}">
                    @foreach ($rows as $row)
                        <x-baris-soalan :left="$row['left'] ?? ''" :right="$row['right'] ?? ''" />
                    @endforeach
                </ol>
                <template data-custom-row><x-baris-soalan /></template>
                <button type="button" class="btn mt-4" data-custom-add>Tambah soalan</button>
                <p class="mt-2 text-sm">Paling banyak {{ config('gamimath.custom_questions_max') }} soalan. Baris kosong diabaikan.</p>
                @foreach ($errors->get('questions*') as $messages)
                    <p role="alert" class="mt-2 font-bold text-error">{{ is_array($messages) ? $messages[0] : $messages }}</p>
                @endforeach
            </fieldset>

            <fieldset data-source="rawak">
                <legend class="mb-2 font-bold">Julat nombor</legend>
                <p class="mb-3" data-range-hint></p>
                <div class="mb-4 flex flex-wrap items-center gap-2" data-presets aria-label="Cadangan tahap kesukaran"></div>
                <div class="grid grid-cols-2 gap-4">
                    <label class="grid gap-1">Minimum
                        <input type="number" name="min_value" value="{{ old('min_value', $topic->min_value) }}" min="0" max="10000" required inputmode="numeric" class="input w-full text-lg">
                    </label>
                    <label class="grid gap-1">Maksimum
                        <input type="number" name="max_value" value="{{ old('max_value', $topic->max_value) }}" min="1" max="10000" required inputmode="numeric" class="input w-full text-lg">
                    </label>
                </div>
                <x-field-error name="min_value" />
                <x-field-error name="max_value" />
            </fieldset>

            <label class="flex cursor-pointer items-center gap-3">
                <input type="hidden" name="is_active" value="0">
                <input type="checkbox" name="is_active" value="1" class="toggle toggle-success" @checked(old('is_active', $topic->is_active))>
                <span><strong>Aktif</strong>: murid boleh memilih topik ini</span>
            </label>

            <div class="flex flex-wrap gap-3">
                <button class="btn btn-primary">Simpan topik</button>
                <a href="{{ route('guru.topics.index') }}" class="btn btn-ghost">Batal</a>
            </div>
        </div>

        <aside data-source="rawak" class="rounded-box bg-(--op-soft) p-5 lg:sticky lg:top-8">
            <h2 class="text-xl">Contoh soalan</h2>
            <div data-preview aria-live="polite" class="mt-3 min-h-52"></div>
            <button type="button" class="btn w-full" data-preview-again>Jana contoh lain</button>
        </aside>

        <script type="application/json" data-preset-values>@json(config('gamimath.presets'))</script>
    </form>
</x-guru-layout>
