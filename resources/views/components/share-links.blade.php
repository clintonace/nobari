{{--
    Share links for a page: LinkedIn, WhatsApp, X and "copy link".
    Plain links (no third-party scripts); "copy link" appears once JavaScript runs (app.js).
    <x-share-links :url="$url" :text="$text" />
--}}
@props([
    'url',
    'text',
])

@php
    $links = [
        ['linkedin', 'https://www.linkedin.com/sharing/share-offsite/?url='.rawurlencode($url), 'share_linkedin', 'LinkedIn'],
        ['message-circle', 'https://wa.me/?text='.rawurlencode($text.' '.$url), 'share_whatsapp', 'WhatsApp'],
        ['x-logo', 'https://x.com/intent/post?url='.rawurlencode($url).'&text='.rawurlencode($text), 'share_x', 'X'],
    ];
    $button = 'inline-flex h-10 items-center gap-2 rounded-md border border-line px-3 text-sm font-semibold text-fg transition-colors duration-200 hover:border-accent hover:text-accent focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent';
@endphp

<div {{ $attributes }}>
    <ul class="flex flex-wrap gap-2" role="list">
        @foreach ($links as [$icon, $href, $labelKey, $name])
            <li>
                <a href="{{ $href }}" target="_blank" rel="noopener noreferrer" class="{{ $button }}" aria-label="{{ __("careers.role.{$labelKey}") }}">
                    <x-line-icon :name="$icon" class="size-4" />
                    <span aria-hidden="true">{{ $name }}</span>
                </a>
            </li>
        @endforeach
        <li>
            <button type="button" class="{{ $button }}" data-copy-link="{{ $url }}" data-copied-label="{{ __('careers.role.copied') }}" hidden>
                <x-line-icon name="link" class="size-4" />
                <span>{{ __('careers.role.copy_link') }}</span>
            </button>
        </li>
    </ul>
    <p class="sr-only" role="status" data-copy-status></p>
</div>
