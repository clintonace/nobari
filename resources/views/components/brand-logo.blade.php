{{--
    The company logo (Phase 11 addition), uploaded in Admin → Settings → Logo.
    With no logo set, the slot is shown instead (the "NOBARI" wordmark text).

    <x-brand-logo class="h-8">
        <span>NOBARI</span>
    </x-brand-logo>

    The height comes from the class; the width follows the logo. With a
    dark-mode logo, each image shows only in its theme ([data-theme] on <html>).
    Alt text is empty: the surrounding link carries the accessible name.
--}}
@php
    $settings = app(\App\Settings\SiteSettings::class);
    $logo = $settings->logoUrl();
    $logoDark = $settings->logoDarkUrl();
@endphp

@if ($logo)
    <img src="{{ $logo }}" alt="" decoding="async" {{ $attributes->class(['brand-logo block w-auto max-w-[12rem] object-contain object-left', 'dark:hidden' => $logoDark]) }}>
    @if ($logoDark)
        <img src="{{ $logoDark }}" alt="" decoding="async" {{ $attributes->class(['brand-logo hidden w-auto max-w-[12rem] object-contain object-left dark:block']) }}>
    @endif
@else
    {{ $slot }}
@endif
