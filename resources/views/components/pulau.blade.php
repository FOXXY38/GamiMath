@props(['operation'])
{{-- Mercu tanda setiap pulau menggambarkan operasinya. --}}
<svg {{ $attributes->class('island') }} viewBox="0 0 260 200" aria-hidden="true">
    <ellipse cx="130" cy="164" rx="126" ry="32" fill="#e9faf8"/>
    @switch($operation->value)
        @case('tambah')
            {{-- Dua bukit bergabung --}}
            <ellipse cx="130" cy="156" rx="112" ry="27" fill="#ffe3a3"/>
            <path d="M34 152q10-70 52-70t46 70z" fill="#4aa85b"/>
            <path d="M104 152q12-104 62-104t62 104z" fill="#2f8b45"/>
            <path d="M58 90q-4-26 2-44" stroke="#8b5a2b" stroke-width="8" fill="none" stroke-linecap="round"/>
            <path d="M60 46q-26-12-38 8 20-6 38-8 26-14 40 6-20-6-40-6-4-24 14-30-2 16-14 30-10-20-26-20 8 14 26 20z" fill="#1f6d36"/>
            @break
        @case('tolak')
            {{-- Gunung berapi yang puncaknya telah tiada --}}
            <ellipse cx="130" cy="156" rx="112" ry="27" fill="#ffe3a3"/>
            <path d="M40 152 98 56h72l54 96z" fill="#a9492f"/>
            <path d="M98 56h72l14 25q-12 14-22 0-10 18-24 2-12 16-26-2-10 12-29 1z" fill="#ff7a4d"/>
            <ellipse cx="134" cy="56" rx="36" ry="9" fill="#5e2010"/>
            <circle cx="122" cy="30" r="12" fill="#fff"/><circle cx="142" cy="18" r="15" fill="#fff"/>
            @break
        @case('darab')
            {{-- Kumpulan pokok yang sama banyak --}}
            <ellipse cx="130" cy="156" rx="112" ry="27" fill="#ffe3a3"/>
            <path d="M36 152q20-34 94-34t96 34z" fill="#6fb34f"/>
            @foreach ([[62, 118], [130, 104], [198, 118]] as [$x, $y])
                <path d="M{{ $x }} {{ $y + 22 }}V{{ $y - 20 }}" stroke="#7a4a24" stroke-width="9" stroke-linecap="round"/>
                <circle cx="{{ $x }}" cy="{{ $y - 44 }}" r="28" fill="#c2559f"/>
                <circle cx="{{ $x - 9 }}" cy="{{ $y - 52 }}" r="6" fill="#ffd1ec"/><circle cx="{{ $x + 10 }}" cy="{{ $y - 40 }}" r="6" fill="#ffd1ec"/>
            @endforeach
            @break
        @case('bahagi')
            {{-- Pulau terbahagi dua sama besar, disambung jambatan --}}
            <path d="M16 156q0-27 100-27v54q-100 0-100-27zM144 129q100 0 100 27t-100 27z" fill="#ffe3a3"/>
            <path d="M30 150q8-82 50-82 30 0 34 82z" fill="#4a8fdb"/><path d="M146 150q4-82 34-82 42 0 50 82z" fill="#4a8fdb"/>
            <path d="M62 78q18-20 38 6-18 10-38-6zM160 84q20-26 38-6-20 16-38 6z" fill="#fff"/>
            <path d="M108 138q22-16 44 0" stroke="#8b5a2b" stroke-width="9" fill="none" stroke-linecap="round"/>
            <path d="M108 122q22-16 44 0M112 122v12M130 114v14M148 122v12" stroke="#8b5a2b" stroke-width="4" fill="none" stroke-linecap="round"/>
            @break
    @endswitch
    <rect x="98" y="136" width="64" height="54" rx="14" fill="var(--op-dark)"/>
    <rect x="98" y="131" width="64" height="54" rx="14" fill="var(--op)"/>
    <g stroke="#fff" stroke-width="8" stroke-linecap="round" fill="#fff">
        @switch($operation->value)
            @case('tambah')<path d="M130 145v26M117 158h26"/>@break
            @case('tolak')<path d="M117 158h26"/>@break
            @case('darab')<path d="m120 148 20 20m0-20-20 20"/>@break
            @case('bahagi')<path d="M117 158h26"/><g stroke="none"><circle cx="130" cy="146" r="5"/><circle cx="130" cy="170" r="5"/></g>@break
        @endswitch
    </g>
</svg>
