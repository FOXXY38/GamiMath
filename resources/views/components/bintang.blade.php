@props(['filled' => true])
<svg {{ $attributes }} viewBox="0 0 100 96" aria-hidden="true">
    <path d="m50 6 13 28 31 4-23 21 6 31-27-15-27 15 6-31L6 38l31-4z" stroke-width="7" stroke-linejoin="round"
          fill="{{ $filled ? '#ffc93c' : '#e4efee' }}" stroke="{{ $filled ? '#c08a00' : '#b7cfcc' }}"/>
</svg>
