{{--
    <x-button href="..." variant="primary|ghost">Label</x-button>
    Renders an <a> when href is given, otherwise a <button> (type="button" by default).
--}}
@props([
    'href' => null,
    'variant' => 'primary',
    'size' => 'md',
])

@php
    $base = 'inline-flex items-center justify-center gap-2 rounded-md font-semibold whitespace-nowrap '
        .'transition duration-200 ease-out focus-visible:outline-2 focus-visible:outline-offset-3 focus-visible:outline-accent';

    $sizes = [
        'md' => 'h-11 px-5 text-sm',
        'lg' => 'h-12 px-6 text-base',
    ];

    $variants = [
        'primary' => 'bg-accent text-accent-contrast hover:brightness-110 active:brightness-95',
        'ghost' => 'border border-line text-fg hover:border-fg/30 hover:bg-fg/5',
    ];

    $classes = $base.' '.($sizes[$size] ?? $sizes['md']).' '.($variants[$variant] ?? $variants['primary']);
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->class($classes) }}>{{ $slot }}</a>
@else
    <button {{ $attributes->merge(['type' => 'button'])->class($classes) }}>{{ $slot }}</button>
@endif
