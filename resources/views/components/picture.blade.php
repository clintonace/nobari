{{--
    Responsive image from the media library: AVIF, then WebP, with width and
    height set so nothing shifts while it loads.

    <x-picture :asset="$asset" sizes="(min-width: 1024px) 50vw, 100vw" />
    <x-picture :asset="$asset" priority />   (the LCP image: eager, fetchpriority high)
--}}
@props([
    'asset',
    'sizes' => '100vw',
    'priority' => false,
])

@php
    /** @var \App\Models\MediaAsset|null $asset */
    $media = $asset?->image();

    $sources = [];
    $fallback = null;

    if ($media) {
        $originalWidth = $asset->width() ?? max(\App\Models\MediaAsset::WIDTHS);

        // Never offer a variant wider than the original (they are not upscaled).
        $widths = array_values(array_filter(\App\Models\MediaAsset::WIDTHS, fn ($w) => $w <= $originalWidth))
            ?: [min(\App\Models\MediaAsset::WIDTHS)];

        foreach (array_keys(\App\Models\MediaAsset::formats()) as $format) {
            $set = [];

            foreach ($widths as $width) {
                $conversion = \App\Models\MediaAsset::conversionName($format, $width);

                if ($media->hasGeneratedConversion($conversion)) {
                    $set[] = $media->getUrl($conversion).' '.min($width, $originalWidth).'w';
                    $fallback ??= $format === 'webp' ? $media->getUrl($conversion) : null;
                }
            }

            if ($set) {
                $sources[$format] = implode(', ', $set);
            }
        }

        // Variants are made on the queue: until they exist, show the original.
        $fallback ??= $media->getUrl();
    }

    $width = $asset?->width();
    $height = $asset?->height();
    $alt = $asset?->alt ?? '';
@endphp

@if ($media)
    <picture>
        @foreach ($sources as $format => $srcset)
            <source type="image/{{ $format }}" srcset="{{ $srcset }}" sizes="{{ $sizes }}">
        @endforeach
        <img
            src="{{ $fallback }}"
            alt="{{ $alt }}"
            @if ($width && $height) width="{{ $width }}" height="{{ $height }}" @endif
            @if ($priority) fetchpriority="high" @else loading="lazy" decoding="async" @endif
            {{ $attributes->class('h-auto w-full') }}
        >
    </picture>
@endif
