<?php

use App\Settings\SiteSettings;

/*
| Phase 11 addition: the header shrinks on scroll. At the top of the page the
| bar is taller and the logo larger; once the page has scrolled (data-scrolled,
| set by app.js) the bar slims down, the logo scales to 70% and the
| "Pro Services" descriptor fades away. The styles live in resources/css/app.css.
*/

it('marks up the header so it can shrink on scroll', function (string $locale) {
    $html = $this->useLocale($locale)->get(localizedPath('home', $locale))->assertOk()->getContent();

    $header = str($html)->after('<header data-site-header')->before('</header>')->toString();

    expect($header)
        ->toContain('class="site-header sticky top-0')
        ->toContain('site-header-bar glass')
        ->toContain('site-brand mr-auto')
        ->toContain('site-brand-descriptor')
        ->toContain(e(__('ui.brand.descriptor', [], $locale)));
})->with('locales');

it('shrinks an uploaded logo the same way', function () {
    app(SiteSettings::class)->fill(['logo_path' => 'branding/logo.png'])->save();

    $html = $this->useLocale('en')->get('/en')->assertOk()->getContent();

    $brand = str($html)->after('class="site-brand ')->before('</a>')->toString();

    expect($brand)->toContain('/storage/branding/logo.png')
        ->not->toContain('site-brand-descriptor');
});

it('has the shrink styles, and keeps the page below still', function () {
    $css = file_get_contents(resource_path('css/app.css'));

    expect($css)
        ->toContain('.site-header[data-scrolled] .site-brand {')
        ->toContain('transform: scale(0.7);')
        ->toContain('.site-header[data-scrolled] .site-brand-descriptor {')
        // The bar loses 2 × (1rem − 0.375rem) = 1.25rem; the header's margin gives it back.
        ->toContain('padding-block: 1rem;')
        ->toContain('padding-block: 0.375rem;')
        ->toContain('margin-bottom: -1.25rem;');
});
