<?php

/**
 * The href of the EN | DE switch link for $locale in the response HTML.
 */
function switchLinkTo(string $html, string $locale): ?string
{
    preg_match('#<a\s+href="([^"]+)"\s+hreflang="'.$locale.'"\s+lang="'.$locale.'"#', $html, $match);

    return isset($match[1]) ? html_entity_decode($match[1]) : null;
}

it('links every page to the same page in the other language', function (string $page) {
    $html = $this->useLocale('en')->get(localizedPath($page, 'en'))->getContent();
    expect(switchLinkTo($html, 'de'))->toBe(url(localizedPath($page, 'de')));

    $html = $this->useLocale('de')->get(localizedPath($page, 'de'))->getContent();
    expect(switchLinkTo($html, 'en'))->toBe(url(localizedPath($page, 'en')));
})->with('pages');

it('switches from /en/careers to /de/karriere and that page works', function () {
    $html = $this->useLocale('en')->get('/en/careers')->getContent();
    $target = switchLinkTo($html, 'de');

    expect($target)->toBe(url('/de/karriere'));

    $this->useLocale('de')
        ->get(parse_url($target, PHP_URL_PATH))
        ->assertOk()
        ->assertSee('<html lang="de"', false)
        ->assertSee('Karriere &amp; Stellenangebote', false);
});

it('keeps the query string when switching language', function () {
    $html = $this->useLocale('en')->get('/en/careers?workstream=ai')->getContent();

    expect(switchLinkTo($html, 'de'))->toBe(url('/de/karriere?workstream=ai'));
});

it('marks the current language in the switch', function (string $locale) {
    $this->useLocale($locale)
        ->get(localizedPath('about', $locale))
        ->assertSee('lang="'.$locale.'"', false)
        ->assertSeeInOrder(['data-locale-choice="'.$locale.'"', 'aria-current="true"'], false);
})->with('locales');

it('prints hreflang en, de and x-default on every page', function (string $page, string $locale) {
    $this->useLocale($locale)
        ->get(localizedPath($page, $locale))
        ->assertSee('<link rel="alternate" hreflang="en" href="'.url(localizedPath($page, 'en')).'">', false)
        ->assertSee('<link rel="alternate" hreflang="de" href="'.url(localizedPath($page, 'de')).'">', false)
        ->assertSee('<link rel="alternate" hreflang="x-default" href="'.url(localizedPath($page, 'en')).'">', false);
})->with('pages')->with('locales');

it('prints a canonical URL without the query string', function () {
    $this->useLocale('de')
        ->get('/de/karriere?workstream=ai')
        ->assertSee('<link rel="canonical" href="'.url('/de/karriere').'">', false)
        ->assertSee('<meta property="og:locale" content="de_DE">', false)
        ->assertSee('<meta property="og:locale:alternate" content="en_GB">', false);
});
