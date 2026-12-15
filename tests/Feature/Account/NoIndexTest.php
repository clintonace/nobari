<?php

/*
| The candidate dashboard is never indexed, cached or in the sitemap (Phase 11).
*/

it('marks every guest account page noindex and uncached', function (string $locale, string $page) {
    $response = $this->useLocale($locale)->get(accountUrl($page, $locale, $page === 'account_reset' ? ['token' => 'abc'] : []));

    expect($response->status())->toBe(200)
        ->and($response->headers->get('X-Robots-Tag'))->toBe('noindex, nofollow')
        ->and($response->headers->get('Cache-Control'))->toContain('no-store')
        ->and($response->headers->get('Cache-Control'))->toContain('private');
})->with('locales')->with(['account_login', 'account_forgot', 'account_reset', 'account_deleted']);

it('marks every dashboard page noindex and uncached', function (string $locale, string $page) {
    $response = $this->useLocale($locale)
        ->actingAs(accountCandidate(), 'candidate')
        ->get(accountUrl($page, $locale));

    expect($response->status())->toBe(200)
        ->and($response->headers->get('X-Robots-Tag'))->toBe('noindex, nofollow')
        ->and($response->headers->get('Cache-Control'))->toContain('no-store')
        ->and($response->headers->get('Cache-Control'))->toContain('private');
})->with('locales')->with(['account', 'account_profile', 'account_background', 'account_cv', 'account_inbox', 'account_applications', 'account_alerts', 'account_security', 'account_data']);

it('keeps the account out of the sitemaps', function () {
    $this->useLocale('en');
    accountCandidate();

    foreach (['en', 'de'] as $locale) {
        expect($this->get("/sitemap-{$locale}.xml")->assertOk()->getContent())
            ->not->toContain('/en/account')
            ->not->toContain('/de/konto')
            ->not->toContain('job-alerts')
            ->not->toContain('jobalarm');
    }
});
