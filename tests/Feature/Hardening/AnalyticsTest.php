<?php

use App\Support\Analytics;

/*
| Cookieless analytics (Phase 10): the script tag and the data for the event
| tracker (resources/js/analytics.js). The events themselves are sent in the
| browser; the thanks page marks a real submission.
*/

function useAnalytics(string $provider, ?string $siteId = 'nobari.example', string $script = 'https://plausible.io/js/script.js'): void
{
    config([
        'analytics.provider' => $provider,
        'analytics.script_url' => $script,
        'analytics.site_id' => $siteId,
    ]);
}

/** The JSON config the event tracker reads. @return array<string, mixed> */
function analyticsConfig(string $html): ?array
{
    return preg_match('#<script type="application/json" id="nobari-analytics">(.*?)</script>#s', $html, $match)
        ? json_decode($match[1], true)
        : null;
}

it('loads no analytics until it is set up', function () {
    $html = $this->useLocale('en')->get('/en')->assertOk()->getContent();

    expect($html)->not->toContain('nobari-analytics')
        ->and(Analytics::enabled())->toBeFalse();
});

it('is off for an unknown provider or a script URL that is not http(s)', function (string $provider, string $script) {
    useAnalytics($provider, script: $script);

    expect(Analytics::enabled())->toBeFalse()
        ->and($this->useLocale('en')->get('/en')->getContent())->not->toContain('nobari-analytics');
})->with([
    'unknown provider' => ['matomo', 'https://plausible.io/js/script.js'],
    'javascript: URL' => ['plausible', 'javascript:alert(1)'],
    'relative URL' => ['umami', '/script.js'],
]);

it('loads Plausible with defer and its domain', function () {
    useAnalytics('plausible');

    $html = $this->useLocale('en')->get('/en')->assertOk()->getContent();

    expect($html)->toMatch('#<script defer id="nobari-analytics-script" src="https://plausible.io/js/script.js"\s+data-domain="nobari.example"\s*></script>#')
        ->and(analyticsConfig($html))->toBe(['provider' => 'plausible', 'init' => false, 'explore' => '/en/careers', 'join' => '/en/talent-network']);
});

it('initialises Plausible\'s per-site script when no domain is set', function () {
    useAnalytics('plausible', null, 'https://plausible.io/js/pa-AbC123.js');

    $html = $this->useLocale('en')->get('/en')->getContent();

    expect($html)->not->toContain('data-domain')
        ->and(analyticsConfig($html)['init'])->toBeTrue();
});

it('loads Umami with its website id, and the German paths on German pages', function () {
    useAnalytics('umami', 'abc-123', 'https://cloud.umami.is/script.js');

    $html = $this->useLocale('de')->get('/de')->assertOk()->getContent();

    expect($html)->toMatch('#<script defer id="nobari-analytics-script" src="https://cloud.umami.is/script.js"\s+data-website-id="abc-123"#')
        ->and(analyticsConfig($html))->toMatchArray(['provider' => 'umami', 'explore' => '/de/karriere', 'join' => '/de/talent-netzwerk']);
});

it('never loads analytics in the admin', function () {
    useAnalytics('plausible');

    $this->get('/admin/login')->assertOk()->assertDontSee('nobari-analytics', false);
});

it('marks the thanks page as a submission only right after the form was sent', function () {
    useAnalytics('plausible');
    $thanks = localizedPath('join_thanks', 'en');

    $this->useLocale('en')->get($thanks)->assertOk()->assertDontSee('data-analytics-event', false);

    $this->withSession(['talent.submitted' => 'scanner'])
        ->get($thanks)
        ->assertOk()
        ->assertSee('data-analytics-event="Registration submitted"', false)
        ->assertSee('data-analytics-props="{&quot;method&quot;:&quot;scanner&quot;}"', false);
});

it('remembers how the form was filled in for that event', function () {
    filledTalentForm()->call('submit')->assertSet('step', 4);

    expect(session('talent.submitted'))->toBe('manual');
});
