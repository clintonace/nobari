<?php

use App\Settings\SiteSettings;

/*
| Phase 11 redesign of the end of every page:
| - the closing call-to-action panel (blocks/cta): heading words that rise in,
|   a travelling border light, a pointer highlight, and the direct ways to
|   reach NOBARI (email, phone, WhatsApp from Settings, plus the FAQs);
| - the footer: a larger closing line, a scrolling strip of NOBARI's areas of
|   work, and the name drawn very large.
| The motion itself lives in resources/css/closing.css and app.js.
*/

function closingPanel(string $html): string
{
    return str($html)->after('class="cta-panel"')->before('</section>')->toString();
}

it('shows the closing panel with its label, heading words and button', function () {
    $html = $this->useLocale('en')->get('/en')->assertOk()->getContent();

    expect($html)->toContain('<div class="cta-panel" data-reveal data-spotlight>');

    expect(closingPanel($html))
        ->toContain('cta-panel-beam')
        ->toContain(__('ui.closing.label'))
        ->toContain('<span class="reveal-word"><span style="--i: 1">Questions</span></span>')
        ->toContain('<span class="reveal-word"><span style="--i: 3">NOBARI?</span></span>')
        ->toContain('Get in touch with the NOBARI team.')
        ->toContain('href="'.url(localizedPath('contact', 'en')).'"');
});

it('lists the email address and the FAQs as direct ways to reach NOBARI', function (string $locale) {
    $panel = closingPanel($this->useLocale($locale)->get(localizedPath('home', $locale))->assertOk()->getContent());

    expect($panel)
        ->toContain(e(__('ui.closing.direct', [], $locale)))
        ->toContain('href="mailto:info@nobari.local"')
        ->toContain('href="'.url(localizedPath('faqs', $locale)).'"')
        ->toContain(e(__('ui.closing.faqs_hint', [], $locale)))
        ->not->toContain('href="tel:')
        ->not->toContain('wa.me');
})->with('locales');

it('adds phone and WhatsApp once they are set in Settings', function () {
    $settings = app(SiteSettings::class);
    $settings->phone = '+49 30 1234567';
    $settings->whatsapp_number = '+4915112345678';
    $settings->save();

    $panel = closingPanel($this->useLocale('en')->get('/en')->assertOk()->getContent());

    expect($panel)
        ->toContain('href="tel:+49301234567"')
        ->toContain('+49 30 1234567')
        ->toContain('href="https://wa.me/4915112345678"')
        ->toContain('rel="noopener"');
});

it('does not point to the FAQs from the FAQs page itself', function () {
    $panel = closingPanel($this->useLocale('en')->get(localizedPath('faqs', 'en'))->assertOk()->getContent());

    expect($panel)->toContain('href="mailto:info@nobari.local"')
        ->not->toContain(__('ui.closing.faqs_hint'));
});

it('shows the footer closing line, the scrolling strip and the large name', function (string $locale) {
    $html = $this->useLocale($locale)->get(localizedPath('about', $locale))->assertOk()->getContent();
    $footer = str($html)->after('<footer')->toString();

    $firstWord = strtok(__('ui.footer.cta_title', [], $locale), ' ');

    expect($footer)
        ->toContain('data-reveal>')
        ->toContain(e(__('ui.footer.cta_label', [], $locale)))
        ->toContain('<span class="reveal-word"><span style="--i: 1">'.e($firstWord).'</span></span>')
        ->toContain('<div class="footer-ticker" aria-hidden="true">')
        ->toContain('<div class="footer-wordmark" data-reveal aria-hidden="true">')
        ->toContain('<span style="--i: 0">N</span>');

    // Three copies of the list, so the strip loops without a seam.
    foreach (__('ui.footer.ticker', [], $locale) as $item) {
        expect(substr_count($footer, '<li>'.e($item).'</li>'))->toBe(3);
    }
})->with('locales');

it('leaves the closing line off the Join page, but keeps the strip and the name', function () {
    $footer = str($this->useLocale('en')->get(localizedPath('join', 'en'))->assertOk()->getContent())->after('<footer')->toString();

    expect($footer)->not->toContain('footer-closing')
        ->toContain('footer-ticker')
        ->toContain('footer-wordmark');
});

it('plays the animations only when they scroll in, and never under reduced motion', function () {
    $js = file_get_contents(resource_path('js/app.js'));
    $css = file_get_contents(resource_path('css/closing.css'));

    expect($js)
        ->toContain('function initReveal()')
        ->toContain("matchMedia('(prefers-reduced-motion: reduce)')")
        ->toContain('initReveal();')
        ->toContain('initSpotlight();')
        ->and($css)
        ->toContain('[data-reveal][data-animate] .reveal-item')
        ->toContain('@media (prefers-reduced-motion: reduce)')
        ->and(file_get_contents(resource_path('css/app.css')))->toContain("@import './closing.css';");
});
