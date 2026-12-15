{{--
    Candidate login, two-factor and password pages (Phase 11): the same format
    as the admin's sign-in page: one centred glass card on the dashboard
    backdrop, the brand above the heading. Never indexed or cached (AccountPage).

    Phase 11 addition: the photo chosen in Admin → Settings ("Sign-in page
    photos") stands on the card on phones and fills a panel on the left on
    large screens (partials/auth-visual).

    Phase 11 redesign: without a photo, a panel with the way back to the
    website, a short line, what the account is for and the network drawing
    (partials/auth-showcase): the left half on large screens, a compact band
    above the card on phones.

    <x-layouts.account-simple :title="__('account.login.title')" :intro="...">...</x-layouts.account-simple>
--}}
@props([
    'title',
    'intro' => null,
])

@php
    $locale = app()->getLocale();
    $visual = app(\App\Settings\SiteSettings::class)->authImage('talent');
@endphp
<!DOCTYPE html>
<html lang="{{ $locale }}" data-theme="dark" class="account-html">
<head>
    <meta charset="utf-8">
    <script nonce="{{ Vite::cspNonce() }}">
        (function(){try{var t=localStorage.getItem('theme');
        if(!t){t=matchMedia('(prefers-color-scheme: dark)').matches?'dark':'light'}
        document.documentElement.dataset.theme=t}catch(e){document.documentElement.dataset.theme='dark'}})();
    </script>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} | {{ __('account.brand') }}</title>
    @if ($intro)
        <meta name="description" content="{{ $intro }}">
    @endif
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#e6ebf1" media="(prefers-color-scheme: light)">
    <meta name="theme-color" content="#070b12" media="(prefers-color-scheme: dark)">
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="stylesheet" href="{{ asset('fonts/filament/filament/inter/index.css') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="account-body">
    <div class="dash-simple-tools">
        @include('partials.language-switch')
        @include('partials.theme-toggle')
    </div>

    <main id="main" class="dash-simple">
        @if ($visual?->image())
            @include('partials.auth-visual', ['asset' => $visual])
        @else
            @include('partials.auth-showcase')
        @endif

        <div class="dash-simple-card dash-glass">
            <a href="{{ route('home') }}" class="dash-brand mx-auto block w-fit" aria-label="{{ __('account.brand') }}"><x-brand-logo class="mx-auto h-9">{{ __('account.brand') }}</x-brand-logo></a>
            <h1 class="mt-4 text-center text-2xl font-bold tracking-tight text-fg">{{ $title }}</h1>
            @if ($intro)
                <p class="mt-2 text-center text-sm text-muted">{{ $intro }}</p>
            @endif

            <div class="mt-8">
                {{ $slot }}
            </div>
        </div>
    </main>
</body>
</html>
