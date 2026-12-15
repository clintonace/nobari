{{-- Illustration (Phase 11 addition, German lessons): the European levels A1 to C2 as a rising bar chart. Decorative. --}}
<svg viewBox="0 0 240 140" fill="none" aria-hidden="true" focusable="false" {{ $attributes->class('illustration illustration-growth') }}>
    <g class="text-line" stroke="currentColor" stroke-width="1" opacity=".7">
        <path d="M18 112h206" />
        <path d="M18 80h206M18 48h206" stroke-dasharray="2 6" />
    </g>
    @foreach ([['A1', 100], ['A2', 88], ['B1', 74], ['B2', 60], ['C1', 44], ['C2', 28]] as $i => [$level, $top])
        @php($x = 26 + $i * 34)
        <rect x="{{ $x }}" y="{{ $top }}" width="22" height="{{ 112 - $top }}" rx="3"
            class="illustration-bar {{ $i < 4 ? 'fill-accent' : 'fill-line' }}" style="--i: {{ $i }}" fill-opacity="{{ $i < 4 ? 0.25 + $i * 0.2 : 1 }}" />
        <text x="{{ $x + 11 }}" y="128" text-anchor="middle" class="fill-muted" font-size="10" font-weight="600" font-family="inherit">{{ $level }}</text>
    @endforeach
    {{-- The climb, with a flag on B2 --}}
    <g class="text-accent" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <path d="M37 92 71 80l34-14 34-14" />
        <path d="M139 52V26" stroke-width="1.5" />
        <path d="M139 26h18l-5 6 5 6h-18" fill="currentColor" fill-opacity=".25" stroke-width="1.5" />
    </g>
</svg>
