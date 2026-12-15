<?php

use App\Settings\SiteSettings;

it('shows the contact details from Settings in the footer', function (string $locale) {
    $settings = app(SiteSettings::class);
    $settings->contact_email = 'hello@nobari.example';
    $settings->phone = '+49 30 1234567';
    $settings->whatsapp_number = '+4915112345678';
    $settings->address = "Musterstraße 1\n10115 Berlin";
    $settings->social_links = [
        ['network' => 'linkedin', 'url' => 'https://www.linkedin.com/company/nobari'],
        ['network' => 'xing', 'url' => 'https://www.xing.com/pages/nobari'],
    ];
    $settings->save();

    $this->useLocale($locale)
        ->get(localizedPath('home', $locale))
        ->assertOk()
        ->assertSee('href="mailto:hello@nobari.example"', false)
        ->assertSee('href="tel:+49301234567"', false)
        ->assertSee('href="https://wa.me/4915112345678"', false)
        ->assertSee('Musterstraße 1<br />', false)
        ->assertSee('href="https://www.linkedin.com/company/nobari"', false)
        ->assertSeeInOrder(['LinkedIn', 'XING']);
})->with('locales');

it('leaves out contact details that are not set', function () {
    $this->useLocale('en')
        ->get('/en')
        ->assertOk()
        ->assertSee('href="mailto:info@nobari.local"', false)
        ->assertDontSee('href="tel:', false)
        ->assertDontSee('wa.me', false)
        ->assertDontSee('<address', false);
});

it('escapes the address', function () {
    $settings = app(SiteSettings::class);
    $settings->address = '<script>alert(1)</script>';
    $settings->save();

    $this->useLocale('en')
        ->get('/en')
        ->assertDontSee('<script>alert(1)</script>', false)
        ->assertSee('&lt;script&gt;', false);
});
