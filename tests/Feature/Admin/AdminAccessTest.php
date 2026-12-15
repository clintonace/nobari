<?php

use App\Models\User;
use App\Support\AdminRole;
use Filament\Facades\Filament;

beforeEach(fn () => Filament::setCurrentPanel('admin'));

it('redirects guests from /admin to the login page', function (string $path) {
    $this->get($path)->assertRedirect('/admin/login');
})->with(['/admin', '/admin/settings', '/admin/shield/roles']);

it('shows the login page', function () {
    $this->get('/admin/login')->assertOk();
});

it('lets every staff role into the dashboard once 2FA is set up', function (AdminRole $role) {
    $this->actingAs(staffUser($role))->get('/admin')->assertOk();
})->with(AdminRole::cases());

it('forces 2FA set-up before any admin page', function (AdminRole $role, string $path) {
    $user = staffUser($role, twoFactor: false);

    $this->actingAs($user)
        ->get($path)
        ->assertRedirect(Filament::getSetUpRequiredMultiFactorAuthenticationUrl());
})->with(AdminRole::cases())->with(['/admin', '/admin/settings']);

it('shows the 2FA set-up page to a user without 2FA', function () {
    $this->actingAs(staffUser(AdminRole::Recruiter, twoFactor: false))
        ->get(Filament::getSetUpRequiredMultiFactorAuthenticationUrl())
        ->assertOk();
});

it('refuses users without a staff role', function () {
    $user = User::factory()->withTwoFactor()->create();

    $this->actingAs($user)->get('/admin')->assertForbidden();
});

it('marks admin pages noindex', function () {
    $this->get('/admin/login')->assertHeader('X-Robots-Tag', 'noindex, nofollow');
});

it('lets only super_admin manage roles', function () {
    $this->actingAs(staffUser(AdminRole::SuperAdmin))->get('/admin/shield/roles')->assertOk();
    $this->actingAs(staffUser(AdminRole::ContentEditor))->get('/admin/shield/roles')->assertForbidden();
    $this->actingAs(staffUser(AdminRole::Recruiter))->get('/admin/shield/roles')->assertForbidden();
});

it('stores the 2FA secret encrypted', function () {
    $user = staffUser(AdminRole::Recruiter);

    $raw = DB::table('users')->where('id', $user->id)->value('app_authentication_secret');

    expect($raw)->not->toBe('JBSWY3DPEHPK3PXP')
        ->and($user->fresh()->getAppAuthenticationSecret())->toBe('JBSWY3DPEHPK3PXP');
});

// One request per test: Livewire renders its script tag only once per app
// instance, so a second request in the same test would never see it.
it('loads Livewire on admin pages (asset injection is off site-wide)', function (string $path, bool $signedIn) {
    if ($signedIn) {
        $this->actingAs(staffUser(AdminRole::SuperAdmin));
    }

    $this->get($path)
        ->assertOk()
        ->assertSee('/livewire.js', false);
})->with([
    'login page' => ['/admin/login', false],
    'settings page' => ['/admin/settings', true],
]);
