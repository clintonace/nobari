<?php

/*
| "/" and URLs without a language prefix are handled by the localeCookieRedirect
| middleware. These tests boot without a forced locale, exactly like a real
| request to "/" does.
*/

it('sends a first-time visitor on / to English', function () {
    $this->get('/')->assertRedirect(url('/en'));
});

it('sends a returning visitor on / to the language they used last', function () {
    $this->withCookie('locale', 'de')->get('/')->assertRedirect(url('/de'));
});

it('redirects a URL without a language prefix to the remembered language', function () {
    $this->withCookie('locale', 'de')->get('/about')->assertRedirect(url('/de/ueber-uns'));
});

it('ignores an unsupported language in the cookie', function () {
    $this->withCookie('locale', 'fr')->get('/')->assertRedirect(url('/en'));
});

it('remembers the language of the page visited in a cookie', function (string $locale) {
    $this->useLocale($locale)
        ->get(localizedPath('contact', $locale))
        ->assertOk()
        ->assertCookie('locale', $locale);
})->with('locales');

it('never redirects on the browser language', function () {
    // A German browser opening an English page stays on the English page.
    $this->useLocale('en')
        ->withHeader('Accept-Language', 'de-DE,de;q=0.9')
        ->get('/en/about')
        ->assertOk()
        ->assertSee('<html lang="en"', false);
});

it('does not use the browser language for the / redirect either', function () {
    $this->withHeader('Accept-Language', 'de-DE,de;q=0.9')->get('/')->assertRedirect(url('/en'));
});

it('renders a hidden suggestion for the other language, written in that language', function () {
    $this->useLocale('en')
        ->get('/en/about')
        ->assertSee('data-locale-suggestion="de"', false)
        ->assertSee('Diese Seite gibt es auch auf Deutsch.')
        ->assertSee('Auf Deutsch ansehen')
        ->assertDontSee('data-locale-suggestion="en"', false);

    $this->useLocale('de')
        ->get('/de/ueber-uns')
        ->assertSee('data-locale-suggestion="en"', false)
        ->assertSee('This page is also available in English.');
});

it('keeps the suggestion hidden until the script decides to show it', function () {
    $html = $this->useLocale('en')->get('/en')->getContent();

    preg_match('#<div\s+data-locale-suggestion="de"[^>]*>#s', $html, $tag);

    expect($tag[0] ?? '')->toContain('hidden')
        ->and($tag[0] ?? '')->toContain('lang="de"');
});

it('suggests the same page, not the home page', function () {
    $this->useLocale('en')
        ->get('/en/careers')
        ->assertSeeInOrder(['data-locale-suggestion="de"', 'href="'.url('/de/karriere').'"'], false);
});
