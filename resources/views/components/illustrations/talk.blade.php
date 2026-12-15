{{-- Illustration (Phase 11 addition, German lessons): two speech bubbles, a greeting in German and its answer. Decorative. --}}
<svg viewBox="0 0 240 140" fill="none" aria-hidden="true" focusable="false" {{ $attributes->class('illustration illustration-talk') }}>
    <g class="text-line" stroke="currentColor" stroke-width="1" opacity=".7">
        <path d="M12 128h216" stroke-dasharray="2 6" />
    </g>
    {{-- Colleague: "Hallo!" --}}
    <g class="text-muted" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round">
        <path d="M22 26a12 12 0 0 1 12-12h86a12 12 0 0 1 12 12v32a12 12 0 0 1-12 12H58l-18 16v-16h-6a12 12 0 0 1-12-12z" fill="currentColor" fill-opacity=".06" />
        <circle cx="30" cy="108" r="10" />
        <path d="M16 128c2-8 8-12 14-12s12 4 14 12" />
    </g>
    <text x="77" y="48" text-anchor="middle" class="fill-fg" font-size="20" font-weight="700" font-family="inherit">Hallo!</text>
    {{-- You: "Moin!" --}}
    <g class="text-accent" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round">
        <path d="M108 66a12 12 0 0 1 12-12h86a12 12 0 0 1 12 12v28a12 12 0 0 1-12 12h-6v16l-18-16h-62a12 12 0 0 1-12-12z" fill="currentColor" fill-opacity=".14" />
        <circle cx="210" cy="108" r="10" />
        <path d="M196 128c2-8 8-12 14-12s12 4 14 12" />
    </g>
    <text x="163" y="86" text-anchor="middle" class="fill-fg" font-size="20" font-weight="700" font-family="inherit">Moin!</text>
    <g class="text-accent" fill="currentColor">
        <circle cx="140" cy="28" r="2.5" /><circle cx="150" cy="28" r="2.5" opacity=".6" /><circle cx="160" cy="28" r="2.5" opacity=".3" />
    </g>
</svg>
