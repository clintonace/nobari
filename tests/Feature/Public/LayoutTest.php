<?php

use App\Support\Navigation;

it('shows every main navigation link in the current language', function (string $locale) {
    $response = $this->useLocale($locale)->get(localizedPath('home', $locale));

    foreach (Navigation::MAIN as $page) {
        $response->assertSee('href="'.url(localizedPath($page, $locale)).'"', false)
            ->assertSee(e(__("ui.nav.{$page}", [], $locale)), false);
    }
})->with('locales');

it('marks the current page in the navigation', function () {
    $this->useLocale('de')
        ->get('/de/karriere')
        ->assertSeeInOrder(['href="'.url('/de/karriere').'"', 'aria-current="page"'], false);
});

it('has a Join the Talent Network button', function (string $locale) {
    $this->useLocale($locale)
        ->get(localizedPath('about', $locale))
        ->assertSee('href="'.url(localizedPath('join', $locale)).'"', false)
        ->assertSee(e(__('ui.cta.join', [], $locale)), false);
})->with('locales');

it('links the legal pages from the footer', function (string $locale) {
    $response = $this->useLocale($locale)->get(localizedPath('home', $locale));

    foreach (Navigation::LEGAL as $page) {
        $response->assertSee('href="'.url(localizedPath($page, $locale)).'"', false)
            ->assertSee(__("ui.legal.{$page}", [], $locale));
    }
})->with('locales');

it('has a mobile menu button wired to the menu', function () {
    $this->useLocale('en')
        ->get('/en')
        ->assertSee('data-menu-toggle', false)
        ->assertSee('aria-controls="mobile-menu"', false)
        ->assertSee('aria-expanded="false"', false)
        ->assertSee('<div id="mobile-menu" hidden', false);
});

it('sets the theme before any stylesheet loads', function () {
    $html = $this->useLocale('en')->get('/en')->getContent();

    $script = strpos($html, "localStorage.getItem('theme')");
    $firstStylesheetOrPreload = min(array_filter([
        strpos($html, 'rel="stylesheet"'),
        strpos($html, 'rel="preload"'),
    ], fn ($position) => $position !== false) ?: [PHP_INT_MAX]);

    expect($script)->not->toBeFalse()
        ->and($script)->toBeLessThan($firstStylesheetOrPreload)
        ->and($html)->toContain('data-theme-toggle')
        ->and($html)->toContain('<meta name="theme-color" content="#0a0f1a" media="(prefers-color-scheme: dark)">');
});

it('loads no Livewire JavaScript on content pages', function (string $page) {
    $this->useLocale('en')
        ->get(localizedPath($page, 'en'))
        ->assertDontSee('livewire.js', false)
        ->assertDontSee('livewire.min.js', false)
        ->assertDontSee('livewire.esm', false);
})->with(fn () => array_values(array_diff(Navigation::allPages(), ['careers', 'join'])));

it('loads Livewire on the pages with live forms', function (string $page) {
    $this->useLocale('en')->get(localizedPath($page, 'en'))->assertSee('livewire', false);
})->with(['careers', 'join']);

it('has a skip link to the main content', function () {
    $this->useLocale('de')
        ->get('/de')
        ->assertSee('href="#main"', false)
        ->assertSee('Zum Hauptinhalt springen')
        ->assertSee('<main id="main"', false);
});

it('keeps /health outside the language routes', function () {
    $this->get('/health')->assertOk()->assertJson(['db' => true]);
});
