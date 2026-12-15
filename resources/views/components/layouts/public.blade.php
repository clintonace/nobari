{{--
    Public site layout.

    <x-layouts.public page="about">...</x-layouts.public>

    page        key in lang/{locale}/pages.php (title + description come from there)
    livewire    true only on pages that host a Livewire component (Careers, Join, Contact)
    noindex     true for thank-you and verification pages
--}}
@props([
    'page',
    'title' => null,
    'description' => null,
    'image' => null,
    'schema' => null,
    'livewire' => false,
    'noindex' => false,
])

@php
    $urls = app(\App\Support\LocalizedUrls::class);

    $title ??= __("pages.{$page}.meta_title");
    $fullTitle = $page === 'home' ? $title : $title.' | '.config('app.name');
    $description ??= __("pages.{$page}.meta_description");
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" data-theme="light">
<head>
    <meta charset="utf-8">
    {{-- Set the theme before anything paints: no flash of the wrong theme. --}}
    <script nonce="{{ Vite::cspNonce() }}">
        (function(){try{var t=localStorage.getItem('theme');
        if(!t){t=matchMedia('(prefers-color-scheme: dark)').matches?'dark':'light'}
        document.documentElement.dataset.theme=t}catch(e){document.documentElement.dataset.theme='light'}})();
    </script>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <x-seo
        :title="$fullTitle"
        :description="$description"
        :canonical="$urls->canonical()"
        :alternates="$urls->alternates()"
        :image="$image"
        :schema="$schema"
        :noindex="$noindex"
    />

    <meta name="theme-color" content="#f6f7f9" media="(prefers-color-scheme: light)">
    <meta name="theme-color" content="#0a0f1a" media="(prefers-color-scheme: dark)">
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">

    <link rel="preload" href="{{ Vite::asset('resources/fonts/manrope-latin-wght.woff2') }}" as="font" type="font/woff2" crossorigin>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @include('partials.analytics')

    @if ($livewire)
        @livewireStyles
    @endif
</head>
<body class="flex min-h-dvh flex-col">
    <a href="#main" class="skip-link rounded-md bg-accent px-4 py-3 text-sm font-semibold text-accent-contrast">
        {{ __('ui.skip_link') }}
    </a>

    <div class="data-grid" aria-hidden="true"></div>

    @include('partials.header')

    <main id="main" tabindex="-1" class="flex-1 focus:outline-none">
        {{ $slot }}
    </main>

    @include('partials.footer')

    @include('partials.language-suggestion')

    @if ($livewire)
        @livewireScripts
    @endif
</body>
</html>
