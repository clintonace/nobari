<?php

/*
| Livewire update requests on the public site go to /{locale}/livewire-…/update.
| Livewire looks up the route of the page a component lives on with every
| update; the /en and /de routes only exist when the URL starts with the
| language, so a prefix-less endpoint answered 404 (found in the Phase 5
| browser check). These tests send a real update request, as the browser does.
*/

it('answers Livewire updates from the public pages', function (string $page, string $locale, string $call) {
    $html = $this->useLocale($locale)->get(localizedPath($page, $locale))->assertOk()->getContent();

    preg_match('/data-update-uri="([^"]+)"/', $html, $uri);
    preg_match('/wire:snapshot="([^"]+)"/', $html, $snapshot);

    expect($uri[1])->toContain("/{$locale}/livewire-");

    $this->withHeaders(['X-Livewire' => '1'])
        ->postJson($uri[1], [
            'components' => [[
                'snapshot' => html_entity_decode($snapshot[1]),
                'updates' => [],
                'calls' => [['method' => $call, 'params' => [], 'metadata' => []]],
            ]],
        ])
        ->assertOk();
})->with([
    'join, English' => ['join', 'en', 'back'],
    'join, German' => ['join', 'de', 'back'],
    'careers, English' => ['careers', 'en', '$refresh'],
    'careers, German' => ['careers', 'de', '$refresh'],
]);

it('keeps the plain endpoint for the admin', function () {
    $this->get('/admin/login')->assertOk()->assertSee('/livewire-', false)->assertDontSee('/en/livewire-', false);
});
