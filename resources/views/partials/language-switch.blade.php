{{--
    EN | DE switch. Each link goes to the SAME page in the other language
    (/en/careers ↔ /de/karriere), keeping any query string.
    Clicking a link records an explicit choice (resources/js/app.js) and the
    server remembers the language in the `locale` cookie.
--}}
@php
    $urls = app(\App\Support\LocalizedUrls::class);
    $current = app()->getLocale();
    $supported = \Mcamara\LaravelLocalization\Facades\LaravelLocalization::getSupportedLocales();
@endphp

<ul class="label-mono flex items-center" aria-label="{{ __('ui.language.label') }}">
    @foreach (\App\Support\LocalizedUrls::locales() as $index => $locale)
        @if ($index > 0)
            <li class="px-0.5 text-muted" aria-hidden="true">|</li>
        @endif
        <li>
            <a
                href="{{ $urls->switchTo($locale) }}"
                hreflang="{{ $locale }}"
                lang="{{ $locale }}"
                title="{{ __('ui.language.switch', [], $locale) }}"
                data-locale-choice="{{ $locale }}"
                @if ($locale === $current) aria-current="true" @endif
                @class([
                    'inline-flex h-11 min-w-10 items-center justify-center rounded-md px-1.5 transition-colors duration-200',
                    'text-accent' => $locale === $current,
                    'text-muted hover:text-fg' => $locale !== $current,
                ])
            >
                <span>{{ strtoupper($locale) }}</span>
                <span class="sr-only">&nbsp;&ndash; {{ $supported[$locale]['native'] }}</span>
            </a>
        </li>
    @endforeach
</ul>
