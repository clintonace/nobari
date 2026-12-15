<?php

/*
|--------------------------------------------------------------------------
| NOBARI localisation
|--------------------------------------------------------------------------
|
| Every public URL carries its language: /en/careers, /de/karriere.
| The translated slugs live in lang/{en,de}/routes.php.
|
| The visitor's last language is remembered in the `locale` cookie by
| App\Http\Middleware\RedirectToPreferredLocale, so "/" sends a returning
| visitor back to the language they used. The browser language is never used to redirect;
| resources/js/app.js only *suggests* it with a dismissible banner.
|
*/

return [

    'supportedLocales' => [
        'en' => ['name' => 'English', 'script' => 'Latn', 'native' => 'English', 'regional' => 'en_GB'],
        'de' => ['name' => 'German', 'script' => 'Latn', 'native' => 'Deutsch', 'regional' => 'de_DE'],
    ],

    // false: never redirect on the browser's Accept-Language header (suggest, don't force).
    'useAcceptLanguageHeader' => false,

    // false: the default language keeps its /en prefix, so every page has one canonical URL per language.
    'hideDefaultLocaleInURL' => false,

    'localesOrder' => ['en', 'de'],

    'localesMapping' => [],

    // Locale suffix for LC_TIME and LC_MONETARY.
    'utf8suffix' => env('LARAVELLOCALIZATION_UTF8SUFFIX', '.UTF-8'),

    // Never localise these: health checks, Livewire endpoints and the admin panel.
    'urlsIgnored' => ['/health', '/up', '/livewire/*', '/admin', '/admin/*'],

    'httpMethodsIgnored' => ['POST', 'PUT', 'PATCH', 'DELETE'],
];
