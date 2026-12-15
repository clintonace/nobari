<?php

use App\Models\MediaAsset;
use App\Settings\SiteSettings;
use App\Support\Content\PeopleImages;

/*
| Phase 11 redesign of the talent sign-in pages: without a photo, a panel
| with the way back to the website, a short line, what the account is for
| and the network drawing (partials/auth-showcase); on the login form, field
| icons, a show/hide password button and the other ways in as rows.
| The stock photo is taken off these pages and off the admin sign-in.
*/

it('shows the NOBARI panel beside the login form', function (string $locale) {
    $html = $this->useLocale($locale)->get(accountUrl('account_login', $locale))->assertOk()->getContent();
    $panel = str($html)->after('<aside class="auth-showcase"')->before('</aside>')->toString();

    expect($panel)
        ->toContain('href="'.url(localizedPath('home', $locale)).'"')
        ->toContain(e(__('account.showcase.back', [], $locale)))
        ->toContain(e(__('account.showcase.label', [], $locale)))
        ->toContain(e(__('ui.people.tagline', [], $locale)))
        ->toContain(e(__('account.showcase.points.profile', [], $locale)))
        ->toContain(e(__('account.showcase.points.applications', [], $locale)))
        ->toContain(e(__('account.showcase.points.alerts', [], $locale)))
        ->toContain('class="page-hero-art auth-showcase-art"')
        ->and($html)->not->toContain('auth-visual')
        ->and(substr_count($html, '<h1'))->toBe(1);
})->with('locales');

it('shows the panel on the password pages too', function () {
    $this->useLocale('en')->get(accountUrl('account_forgot'))->assertOk()->assertSee('auth-showcase', false);
});

it('has field icons and a show/hide password button that waits for JavaScript', function () {
    $html = $this->useLocale('en')->get(accountUrl('account_login'))->assertOk()->getContent();

    expect($html)
        ->toContain('class="dash-input auth-input"')
        ->toContain('data-password-toggle="login-password" aria-controls="login-password" aria-pressed="false" hidden')
        ->toContain(__('account.login.show_password'))
        ->toContain(__('account.login.hide_password'))
        ->and(file_get_contents(resource_path('js/app.js')))->toContain('initPasswordToggle();');
});

it('offers joining and setting a first password as rows under the form', function () {
    $html = $this->useLocale('en')->get(accountUrl('account_login'))->assertOk()->getContent();

    expect(substr_count($html, 'class="auth-alt"'))->toBe(2)
        ->and($html)->toContain('href="'.url(localizedPath('join', 'en')).'" class="auth-alt"')
        ->and($html)->toContain(__('account.login.set_password'));
});

it('takes the stock photo off the talent sign-in pages, but keeps one an editor chose', function () {
    $stock = MediaAsset::query()->create(['title' => PeopleImages::TITLE_PREFIX.'Woman working on a laptop']);
    $own = MediaAsset::query()->create(['title' => 'Our team']);
    $migration = database_path('settings/2026_12_14_130000_remove_stock_photo_from_talent_sign_in.php');

    $settings = app(SiteSettings::class);
    $settings->auth_image_talent = $stock->id;
    $settings->auth_image_admin = $stock->id;
    $settings->save();

    (require $migration)->up();
    app()->forgetInstance(SiteSettings::class);

    expect(app(SiteSettings::class)->auth_image_talent)->toBeNull()
        ->and(app(SiteSettings::class)->auth_image_admin)->toBe($stock->id);

    $settings = app(SiteSettings::class);
    $settings->auth_image_talent = $own->id;
    $settings->save();

    (require $migration)->up();
    app()->forgetInstance(SiteSettings::class);

    expect(app(SiteSettings::class)->auth_image_talent)->toBe($own->id);
});

it('takes the stock photo off the admin sign-in, but keeps one an editor chose', function () {
    $stock = MediaAsset::query()->create(['title' => PeopleImages::TITLE_PREFIX.'Business team']);
    $own = MediaAsset::query()->create(['title' => 'Our office']);
    $migration = database_path('settings/2026_12_14_140000_remove_stock_photo_from_admin_sign_in.php');

    $settings = app(SiteSettings::class);
    $settings->auth_image_admin = $stock->id;
    $settings->save();

    (require $migration)->up();
    app()->forgetInstance(SiteSettings::class);

    expect(app(SiteSettings::class)->auth_image_admin)->toBeNull();
    $this->get('/admin/login')->assertOk()->assertDontSee('auth-visual', false);

    $settings = app(SiteSettings::class);
    $settings->auth_image_admin = $own->id;
    $settings->save();

    (require $migration)->up();
    app()->forgetInstance(SiteSettings::class);

    expect(app(SiteSettings::class)->auth_image_admin)->toBe($own->id);
});
