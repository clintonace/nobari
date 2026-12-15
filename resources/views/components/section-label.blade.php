{{--
    Mono structural label: <x-section-label>About</x-section-label>  →  ABOUT

    The section numbers ("02 — What we do") were removed site-wide at the
    client's request. `number` is still accepted so existing calls (CMS blocks,
    page views) keep working, but it is no longer shown.
--}}
@props([
    'number' => null,
    'as' => 'p',
])

<{{ $as }} {{ $attributes->class('label-mono text-accent') }}>
    <span>{{ $slot }}</span>
</{{ $as }}>
