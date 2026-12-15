{{--
    A photo of people from the media library (Phase 11 addition), drawn as a
    cut-out: best with the background removed (transparent PNG or WebP), so the
    people stand on the edge of a section, a card or the screen. A drop shadow
    lifts them off the page; "fade" softens the bottom edge where they are cut off.

    <x-person :id="$data['image'] ?? null" class="block-person" sizes="16rem" />
    <x-person :asset="$asset" priority fade />

    Renders nothing when no image is chosen or the file is gone.
--}}
@props([
    'id' => null,
    'asset' => null,
    'sizes' => '(min-width: 1024px) 24rem, 60vw',
    'priority' => false,
    'fade' => false,
])

@php
    /** @var \App\Models\MediaAsset|null $asset */
    $asset ??= filled($id) ? \App\Models\MediaAsset::query()->find($id) : null;
@endphp

@if ($asset?->image())
    <div {{ $attributes->class(['person', 'person-fade' => $fade]) }}>
        <x-picture :asset="$asset" :sizes="$sizes" :priority="$priority" />
    </div>
@endif
