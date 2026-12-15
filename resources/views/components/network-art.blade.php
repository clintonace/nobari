{{--
    A sparse network drawing (Phase 11 addition): thin lines that draw
    themselves in, nodes that appear, and two accent points that keep pulsing.
    Decorative. Used beside the heading of the inner pages (blocks/page_header)
    and on the talent sign-in pages (partials/auth-showcase).
    Styles: .page-hero-art in resources/css/pages.css.

    <x-network-art />
--}}
<svg {{ $attributes->class('page-hero-art') }} viewBox="0 0 520 420" fill="none" aria-hidden="true" focusable="false">
    <g class="page-hero-drift">
        <line pathLength="1" style="--i: 0" x1="60" y1="300" x2="170" y2="210" />
        <line pathLength="1" style="--i: 1" x1="170" y1="210" x2="300" y2="250" />
        <line pathLength="1" style="--i: 2" x1="170" y1="210" x2="230" y2="90" />
        <line pathLength="1" style="--i: 3" x1="230" y1="90" x2="380" y2="60" />
        <line pathLength="1" style="--i: 4" x1="300" y1="250" x2="380" y2="60" />
        <line pathLength="1" style="--i: 5" x1="300" y1="250" x2="440" y2="300" />
        <line pathLength="1" style="--i: 6" x1="380" y1="60" x2="480" y2="150" />
        <line pathLength="1" style="--i: 7" x1="480" y1="150" x2="440" y2="300" />
        <line pathLength="1" style="--i: 8" x1="300" y1="250" x2="250" y2="380" />
        <line pathLength="1" style="--i: 9" x1="440" y1="300" x2="250" y2="380" />
        <line pathLength="1" style="--i: 10" x1="60" y1="300" x2="250" y2="380" />
        <circle style="--i: 0" cx="60" cy="300" r="4" />
        <circle style="--i: 1" cx="170" cy="210" r="5" />
        <circle style="--i: 2" cx="230" cy="90" r="4" />
        <circle style="--i: 3" cx="380" cy="60" r="5" />
        <circle style="--i: 4" cx="480" cy="150" r="4" />
        <circle style="--i: 5" cx="440" cy="300" r="5" />
        <circle style="--i: 6" cx="250" cy="380" r="4" />
        <circle class="page-hero-node" style="--i: 7" cx="300" cy="250" r="5" />
        <circle class="page-hero-node page-hero-node-late" style="--i: 8" cx="230" cy="90" r="3.5" />
        <circle class="page-hero-pulse" cx="300" cy="250" r="5" />
        <circle class="page-hero-pulse page-hero-pulse-late" cx="230" cy="90" r="3.5" />
    </g>
</svg>
