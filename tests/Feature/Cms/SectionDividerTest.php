<?php

use App\Models\Faq;

/*
| The animated divider between CMS sections (components/section-divider).
| One before every shown section but the first; none between the stacked
| cards on the homepage; none left behind by a section that shows nothing.
| Homepage only (Phase 11 change): the other pages have no dividers.
*/

function dividerCount(string $html): int
{
    return substr_count($html, 'data-section-divider');
}

it('puts one divider between the homepage sections, and none between the stacked cards', function () {
    $html = $this->useLocale('en')->get('/en')->assertOk()->getContent();

    $stack = str($html)->after('data-stack-cards')->before('id="german-lessons"')->toString();

    // 9 sections; 01–03 are one stack: hero | stack | lessons | steps | roles | FAQs | CTA.
    expect(dividerCount($html))->toBe(6)
        ->and(dividerCount($stack))->toBe(1) // the one just before German lessons, outside the stack
        ->and(str($html)->before('data-stack-cards')->substrCount('data-section-divider'))->toBe(1);
});

it('leaves no divider behind for a section that shows nothing', function () {
    Faq::query()->update(['is_published' => false]);

    $html = $this->useLocale('en')->get('/en')->assertOk()->getContent();

    expect(dividerCount($html))->toBe(5);
});

it('leaves the dividers off every page but the homepage', function (string $key) {
    $html = $this->useLocale('en')->get(localizedPath($key, 'en'))->assertOk()->getContent();

    expect(dividerCount($html))->toBe(0);
})->with(['about', 'what_we_do', 'why_nobari', 'faqs', 'contact']);

it('hides the divider from assistive technology', function () {
    $html = $this->useLocale('en')->get('/en')->assertOk()->getContent();

    expect($html)->toMatch('/aria-hidden="true">\s*<div class="section-divider" data-section-divider>/');
});
