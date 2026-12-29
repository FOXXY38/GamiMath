@props(['mood' => 'biasa'])
{{-- Gami si penyu: maskot GamiMath. Tukar riak muka melalui atribut data-now. --}}
<svg {{ $attributes->class('penyu') }} data-now="{{ $mood }}" viewBox="0 0 220 150" aria-hidden="true">
    <path d="M38 96 14 88q-6 14 10 22z" fill="#58a84f"/>
    <ellipse cx="66" cy="116" rx="26" ry="13" transform="rotate(24 66 116)" fill="#58a84f"/>
    <ellipse cx="132" cy="118" rx="32" ry="14" transform="rotate(38 132 118)" fill="#6cc062"/>
    <path d="M136 92q14-34 34-42l18 34q-18 26-48 26z" fill="#6cc062"/>
    <circle cx="178" cy="56" r="30" fill="#6cc062"/>
    <path d="M30 100Q34 26 94 26t64 74q-64 18-128 0z" fill="#e58a2b"/>
    <path d="M26 98q68 20 136 0 6 14-8 17-60 14-120 0-14-3-8-17z" fill="#ffd98a"/>
    <g fill="none" stroke="#fff3d6" stroke-width="7" stroke-linecap="round">
        <path d="M94 44v24M82 56h24"/>
        <path d="M50 82h18"/>
        <path d="m118 74 15 15m0-15-15 15"/>
    </g>
    <g fill="#12343b">
        <g data-mood="biasa"><circle cx="187" cy="50" r="5.5"/><path d="M178 66q9 8 18 0" fill="none" stroke="#12343b" stroke-width="4" stroke-linecap="round"/></g>
        <g data-mood="gembira"><path d="M180 51q6-9 13 0" fill="none" stroke="#12343b" stroke-width="5" stroke-linecap="round"/><path d="M175 62h24q-3 16-13 15-9 0-11-15z"/></g>
        <g data-mood="sokong"><circle cx="187" cy="50" r="5.5"/><path d="M181 38q6-6 13-2M180 66q7 6 14 1" fill="none" stroke="#12343b" stroke-width="4" stroke-linecap="round"/></g>
    </g>
    <circle cx="170" cy="65" r="5" fill="#f59b7f"/>
</svg>
