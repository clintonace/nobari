{{-- Illustration (Phase 11 addition, German lessons): a week with lesson days marked, beside a clock. Decorative. --}}
<svg viewBox="0 0 240 140" fill="none" aria-hidden="true" focusable="false" {{ $attributes->class('illustration illustration-calendar') }}>
    <g class="text-muted" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round">
        <rect x="24" y="22" width="132" height="100" rx="10" fill="currentColor" fill-opacity=".06" />
        <path d="M24 46h132M52 14v16M128 14v16" stroke-linecap="round" />
    </g>
    @foreach (['M', 'D', 'M', 'D', 'F'] as $i => $day)
        <text x="{{ 40 + $i * 25 }}" y="40" text-anchor="middle" class="fill-muted" font-size="10" font-weight="600" font-family="inherit">{{ $day }}</text>
        @foreach ([0, 1, 2] as $row)
            @php($on = in_array([$i, $row], [[0, 0], [2, 0], [0, 1], [2, 1], [4, 2], [2, 2]], true))
            <rect x="{{ 31 + $i * 25 }}" y="{{ 56 + $row * 22 }}" width="18" height="14" rx="3" class="{{ $on ? 'fill-accent' : 'fill-line' }}" fill-opacity="{{ $on ? 0.85 : 0.6 }}" />
        @endforeach
    @endforeach
    <g class="text-accent" stroke="currentColor" stroke-width="1.5" stroke-linecap="round">
        <circle cx="192" cy="78" r="28" fill="currentColor" fill-opacity=".12" />
        <path d="M192 62v16l11 7" stroke-width="2" />
    </g>
</svg>
