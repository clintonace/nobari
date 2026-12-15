{{--
    SEO head tags for a public page.

    <x-seo
        :title="$fullTitle"          (≤ 60 characters)
        :description="$description"  (≤ 155 characters)
        :canonical="$url"
        :alternates="['en' => ..., 'de' => ...]"
        :image="$shareImageUrl"      (optional, 1200×630)
        :schema="[...]"              (optional JSON-LD: one object or a list)
        :noindex="false"
    />
--}}
@props([
    'title',
    'description',
    'canonical',
    'alternates' => [],
    'image' => null,
    'type' => 'website',
    'schema' => null,
    'noindex' => false,
])

@php
    $locale = app()->getLocale();
    $defaultLocale = config('app.fallback_locale', 'en');
@endphp

<title>{{ $title }}</title>
<meta name="description" content="{{ $description }}">
@if ($noindex)
    <meta name="robots" content="noindex, nofollow">
@endif

<link rel="canonical" href="{{ $canonical }}">
@foreach ($alternates as $altLocale => $altUrl)
    <link rel="alternate" hreflang="{{ $altLocale }}" href="{{ $altUrl }}">
@endforeach
@isset($alternates[$defaultLocale])
    <link rel="alternate" hreflang="x-default" href="{{ $alternates[$defaultLocale] }}">
@endisset

<meta property="og:type" content="{{ $type }}">
<meta property="og:site_name" content="{{ config('app.name') }}">
<meta property="og:title" content="{{ $title }}">
<meta property="og:description" content="{{ $description }}">
<meta property="og:url" content="{{ $canonical }}">
<meta property="og:locale" content="{{ \App\Support\LocalizedUrls::regional($locale) }}">
@foreach (array_keys($alternates) as $altLocale)
    @continue($altLocale === $locale)
    <meta property="og:locale:alternate" content="{{ \App\Support\LocalizedUrls::regional($altLocale) }}">
@endforeach
@if ($image)
    <meta property="og:image" content="{{ $image }}">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
@endif

<meta name="twitter:card" content="{{ $image ? 'summary_large_image' : 'summary' }}">
<meta name="twitter:title" content="{{ $title }}">
<meta name="twitter:description" content="{{ $description }}">
@if ($image)
    <meta name="twitter:image" content="{{ $image }}">
@endif

@if ($schema)
    {{-- JSON_HEX_TAG escapes < and > so content can never close the script tag. --}}
    <script type="application/ld+json">{!! json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
@endif
