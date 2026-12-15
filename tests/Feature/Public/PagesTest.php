<?php

use App\Models\Page;
use App\Support\Navigation;

it('returns 200 for every page in both languages', function (string $page, string $locale) {
    // CMS pages (Phase 3) take their H1 from the page's first block; the others from lang/pages.php.
    $heading = in_array($page, Navigation::CMS, true)
        ? Page::query()->where('key', $page)->firstOrFail()->blocks($locale)[0]['data']['heading']
        : __("pages.{$page}.heading", [], $locale);

    $this->useLocale($locale)
        ->get(localizedPath($page, $locale))
        ->assertOk()
        ->assertSee('<html lang="'.$locale.'"', false)
        ->assertSee(e($heading), false);
})->with('pages')->with('locales');

it('uses translated slugs', function (string $page, string $en, string $de) {
    expect(localizedPath($page, 'en'))->toBe($en)
        ->and(localizedPath($page, 'de'))->toBe($de);

    $this->useLocale('en')->get($en)->assertOk();
    $this->useLocale('de')->get($de)->assertOk();
})->with([
    ['home', '/en', '/de'],
    ['about', '/en/about', '/de/ueber-uns'],
    ['what_we_do', '/en/what-we-do', '/de/leistungen'],
    ['why_nobari', '/en/why-nobari', '/de/warum-nobari'],
    ['careers', '/en/careers', '/de/karriere'],
    ['join', '/en/talent-network', '/de/talent-netzwerk'],
    ['faqs', '/en/faqs', '/de/faq'],
    ['contact', '/en/contact', '/de/kontakt'],
    ['imprint', '/en/imprint', '/de/impressum'],
    ['privacy', '/en/privacy', '/de/datenschutz'],
    ['terms', '/en/terms', '/de/nutzungsbedingungen'],
]);

it('does not serve one language\'s slug under the other language', function () {
    $this->useLocale('de')->get('/de/careers')->assertNotFound();
    $this->useLocale('en')->get('/en/karriere')->assertNotFound();
});

it('returns 404 for an unknown page', function (string $locale) {
    $this->useLocale($locale)->get("/{$locale}/does-not-exist")->assertNotFound();
})->with('locales');

it('has exactly one h1 per page', function (string $page, string $locale) {
    $html = $this->useLocale($locale)->get(localizedPath($page, $locale))->getContent();

    expect(substr_count($html, '<h1'))->toBe(1);
})->with('pages')->with('locales');

it('has a unique title within 60 characters and a description within 155', function (string $locale) {
    $titles = [];

    foreach (Navigation::allPages() as $page) {
        $html = $this->useLocale($locale)->get(localizedPath($page, $locale))->getContent();

        preg_match('#<title>(.*?)</title>#s', $html, $title);
        preg_match('#<meta name="description" content="(.*?)">#s', $html, $description);

        $title = html_entity_decode($title[1] ?? '');
        $description = html_entity_decode($description[1] ?? '');

        expect(mb_strlen($title))->toBeGreaterThan(0)->toBeLessThanOrEqual(60, "Title too long on {$page}: {$title}")
            ->and(mb_strlen($description))->toBeGreaterThan(0)->toBeLessThanOrEqual(155, "Description too long on {$page}");

        $titles[] = $title;
    }

    expect(array_unique($titles))->toHaveCount(count($titles));
})->with('locales');

it('adds Organization JSON-LD on the home page only', function () {
    $this->useLocale('en')->get('/en')
        ->assertSee('<script type="application/ld+json">', false)
        ->assertSee('"@type":"Organization"', false);

    $this->useLocale('en')->get('/en/about')
        ->assertDontSee('application/ld+json', false);
});
