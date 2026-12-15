{{--
    Browser-language suggestion: one hidden toast per other language, written in
    that language. resources/js/app.js shows the one matching the browser language
    on a first visit, unless the visitor has already chosen or dismissed.
    It is fixed to the viewport, so showing it never shifts the layout (CLS).
--}}
@php
    $urls = app(\App\Support\LocalizedUrls::class);
@endphp

@foreach (\App\Support\LocalizedUrls::otherLocales() as $locale)
    <div
        data-locale-suggestion="{{ $locale }}"
        lang="{{ $locale }}"
        role="region"
        aria-label="{{ __('ui.language_suggestion.label', [], $locale) }}"
        hidden
        class="glass fixed inset-x-3 bottom-3 z-50 p-4 sm:inset-x-auto sm:left-4 sm:bottom-4 sm:max-w-sm sm:p-5"
    >
        <p class="text-sm text-fg">{{ __('ui.language_suggestion.message', [], $locale) }}</p>
        <div class="mt-3 flex flex-wrap gap-2">
            <x-button :href="$urls->switchTo($locale)" hreflang="{{ $locale }}" data-locale-choice="{{ $locale }}">
                {{ __('ui.language_suggestion.action', [], $locale) }}
            </x-button>
            <x-button variant="ghost" data-locale-suggestion-dismiss>
                {{ __('ui.language_suggestion.dismiss', [], $locale) }}
            </x-button>
        </div>
    </div>
@endforeach
