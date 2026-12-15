{{--
    A job role as a solid card (no blur: cards sit in long lists). The whole card is the link.
    <x-role-card :role="$role" heading="h2" />
--}}
@props([
    'role',
    'heading' => 'h2',
])

@php
    $locale = app()->getLocale();
    $meta = collect([
        $role->work_arrangement->label(),
        $role->location(),
        $role->engagement_type->label(),
    ])->filter()->implode(' · ');
@endphp

<article {{ $attributes->class('role-card group relative flex h-full flex-col rounded-lg border border-line bg-surface p-6 transition-colors duration-200 hover:border-accent focus-within:border-accent has-[a:focus-visible]:outline-2 has-[a:focus-visible]:outline-offset-2 has-[a:focus-visible]:outline-accent') }}>
    <p class="label-mono text-accent">{{ $role->workstream->label() }}</p>

    <{{ $heading }} class="mt-3 text-lg font-semibold text-fg">
        <a href="{{ $role->publicUrl($locale) }}" class="after:absolute after:inset-0 after:rounded-lg focus-visible:outline-none">{{ $role->translated('title') }}</a>
    </{{ $heading }}>

    <p class="mt-2 text-sm text-muted">{{ $meta }}</p>

    <p class="mt-auto flex items-center gap-2 pt-6 text-sm text-fg">
        <x-line-icon name="calendar" class="size-4 text-muted" />
        @if ($role->deadline)
            {{ __('careers.listing.apply_by', ['date' => $role->deadline->locale($locale)->translatedFormat(__('careers.date_format'))]) }}
        @else
            {{ __('careers.listing.open_until_filled') }}
        @endif
        <x-line-icon name="arrow-right" class="ml-auto size-4 text-accent transition-transform duration-200 group-hover:translate-x-1" />
    </p>
</article>
