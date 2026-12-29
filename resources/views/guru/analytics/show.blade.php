<x-guru-layout :title="$student->name">
    <a href="{{ route('guru.analytics.index') }}" class="underline underline-offset-4">Kembali ke prestasi murid</a>
    <h1 class="mt-3 text-4xl">{{ $student->name }}</h1>
    <p class="mt-2 text-lg">{{ $student->year_level ? "Tahun {$student->year_level}, {$student->class_name}" : 'Tahun dan kelas belum diisi' }} · Tahap {{ $level['level'] }} {{ $level['emoji'] }} · {{ $level['xp'] }} XP · {{ $badgeCount }} lencana</p>

    @if ($sessionCount === 0)
        <p class="mt-6 rounded-box bg-base-100 p-8 text-lg">Murid ini belum menghabiskan sebarang latihan.</p>
    @else
        <dl class="mt-6 grid gap-4 sm:grid-cols-2">
            <x-angka label="Jawapan betul" :value="$accuracy.'%'" />
            <x-angka label="Latihan tamat" :value="$sessionCount" />
        </dl>

        <section class="mt-6 rounded-box bg-base-100 p-5 sm:p-6">
            <h2 class="mb-5 text-xl">Penguasaan mengikut operasi</h2>
            <x-bar-penguasaan :operations="$operations" />
        </section>

        <section class="mt-6">
            <h2 class="text-xl">Rekod latihan</h2>
            <p class="mt-1">Tekan satu latihan untuk melihat soalan yang salah.</p>
            <div class="mt-4 grid gap-3">
                @foreach ($sessions as $session)
                    @php($wrong = $session->attempts->where('is_correct', false))
                    <details class="rounded-box bg-base-100 p-4">
                        <summary class="cursor-pointer">
                            <strong>{{ $session->topic->title }}</strong>
                            <span class="ml-2 tabular-nums">{{ $session->correct_count }} / {{ $session->total_questions }}</span>
                            <span class="ml-2 text-sm tabular-nums">{{ $session->completed_at->format('d/m/Y H:i') }}</span>
                        </summary>
                        @if ($wrong->isEmpty())
                            <p class="mt-3">Semua jawapan betul.</p>
                        @else
                            <ul class="mt-3 grid gap-2 tabular-nums sm:grid-cols-2">
                                @foreach ($wrong as $attempt)
                                    <li class="rounded-xl bg-[#fff1d0] px-4 py-2"><strong>{{ $attempt->question_expression }} = {{ $attempt->correct_answer }}</strong><br>Murid jawab {{ $attempt->student_answer }}</li>
                                @endforeach
                            </ul>
                        @endif
                    </details>
                @endforeach
            </div>
        </section>
    @endif
</x-guru-layout>
