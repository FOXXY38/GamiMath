@props(['operations'])
{{-- Peratus jawapan betul bagi setiap operasi. Satu warna sahaja; operasi dikenal melalui nama dan simbol. --}}
<ul {{ $attributes->class('grid gap-4') }}>
    @foreach ($operations as $row)
        <li class="group grid grid-cols-[7.5rem_1fr_3.5rem] items-center gap-3" tabindex="0" aria-label="{{ $row['operation']->label() }}: {{ $row['accuracy'] === null ? 'belum ada jawapan' : "{$row['accuracy']} peratus, {$row['correct']} daripada {$row['answered']} betul" }}">
            <span class="font-bold"><span class="inline-block w-6 font-display text-xl leading-none" aria-hidden="true">{{ $row['operation']->symbol() }}</span>{{ $row['operation']->label() }}</span>
            <span class="relative h-6 rounded-r bg-base-200" aria-hidden="true">
                @if ($row['accuracy'])<span class="absolute inset-y-0 left-0 rounded-r bg-primary" style="width: {{ $row['accuracy'] }}%"></span>@endif
                <span class="absolute bottom-full left-0 z-10 mb-1 hidden rounded-lg bg-neutral px-3 py-1 text-sm whitespace-nowrap text-neutral-content group-hover:block group-focus:block">{{ $row['answered'] ? "{$row['correct']} daripada {$row['answered']} jawapan betul" : 'Belum ada jawapan' }}</span>
            </span>
            <span class="text-right font-bold tabular-nums" aria-hidden="true">{{ $row['accuracy'] === null ? '–' : "{$row['accuracy']}%" }}</span>
        </li>
    @endforeach
</ul>
