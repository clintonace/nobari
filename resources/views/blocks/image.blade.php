{{-- An image from the media library with an optional caption. --}}
@php($asset = filled($data['image'] ?? null) ? \App\Models\MediaAsset::find($data['image']) : null)

@if ($asset?->image())
    <figure class="mx-auto px-4 py-10 sm:px-6 lg:px-8 {{ ($data['width'] ?? 'wide') === 'text' ? 'max-w-3xl' : 'max-w-7xl' }}">
        <x-picture
            :asset="$asset"
            class="rounded-lg border border-line"
            :sizes="($data['width'] ?? 'wide') === 'text' ? '(min-width: 768px) 48rem, 100vw' : '(min-width: 1280px) 80rem, 100vw'"
        />
        @if (filled($data['caption'] ?? null))
            <figcaption class="mt-3 text-sm text-muted">{{ $data['caption'] }}</figcaption>
        @endif
    </figure>
@endif
