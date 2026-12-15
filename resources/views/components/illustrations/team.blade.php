{{-- Illustration (Phase 11 addition, German lessons): three colleagues connected around one shared task. Decorative. --}}
<svg viewBox="0 0 240 140" fill="none" aria-hidden="true" focusable="false" {{ $attributes->class('illustration illustration-team') }}>
    {{-- Connections, like a small network --}}
    <g class="text-accent" stroke="currentColor" stroke-width="1.5" stroke-dasharray="3 5">
        <path d="M58 60 120 76M182 60 120 76M120 34v32" />
    </g>
    {{-- The shared task --}}
    <g class="text-accent" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round">
        <rect x="96" y="70" width="48" height="34" rx="6" fill="currentColor" fill-opacity=".14" />
        <path d="m108 88 7 7 14-14" stroke-linecap="round" />
    </g>
    {{-- Three people --}}
    <g class="text-muted" stroke="currentColor" stroke-width="1.5" stroke-linecap="round">
        <circle cx="46" cy="48" r="11" fill="currentColor" fill-opacity=".06" />
        <path d="M26 86c3-12 11-18 20-18s17 6 20 18" />
        <circle cx="194" cy="48" r="11" fill="currentColor" fill-opacity=".06" />
        <path d="M174 86c3-12 11-18 20-18s17 6 20 18" />
    </g>
    <g class="text-accent" stroke="currentColor" stroke-width="1.5" stroke-linecap="round">
        <circle cx="120" cy="20" r="11" fill="currentColor" fill-opacity=".14" />
    </g>
    {{-- Small "Wir" (we) tag --}}
    <g class="text-line" stroke="currentColor" stroke-width="1">
        <path d="M12 128h216" stroke-dasharray="2 6" opacity=".7" />
    </g>
    <rect x="94" y="112" width="52" height="20" rx="10" class="fill-accent" />
    <text x="120" y="126" text-anchor="middle" class="fill-accent-contrast" font-size="11" font-weight="700" font-family="inherit">WIR</text>
</svg>
