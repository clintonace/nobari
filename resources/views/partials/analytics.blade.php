{{--
    Cookieless analytics (Phase 10): Plausible or Umami, set in .env
    (config/analytics.php). Nothing at all when it is not set up.

    #nobari-analytics is data for resources/js/analytics.js: the provider and
    the paths whose links count as "Explore Opportunities" and "Join" clicks.
    It is never run, so the CSP leaves it alone. The provider's own script is
    loaded with defer from the host the CSP allows (SecurityHeaders).
--}}
@use('App\Support\Analytics')
@php
    $locale = app()->getLocale();
    $path = fn (string $page) => rtrim((string) parse_url(url($locale.'/'.trans("routes.{$page}", [], $locale)), PHP_URL_PATH), '/');
@endphp

@if (Analytics::enabled())
    <script type="application/json" id="nobari-analytics">{!! json_encode([
        'provider' => Analytics::provider(),
        'init' => Analytics::provider() === 'plausible' && Analytics::siteId() === null,
        'explore' => $path('careers'),
        'join' => $path('join'),
    ], JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>

    @if (Analytics::provider() === 'plausible')
        <script defer id="nobari-analytics-script" src="{{ Analytics::scriptUrl() }}"
            @if (Analytics::siteId()) data-domain="{{ Analytics::siteId() }}" @endif
            @if (Analytics::apiUrl()) data-api="{{ Analytics::apiUrl() }}" @endif></script>
    @else
        <script defer id="nobari-analytics-script" src="{{ Analytics::scriptUrl() }}"
            data-website-id="{{ Analytics::siteId() }}"
            @if (Analytics::apiUrl()) data-host-url="{{ Analytics::apiUrl() }}" @endif></script>
    @endif
@endif
