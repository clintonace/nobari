<?php

use App\Listeners\LogAdminAuthentication;
use App\Support\AdminRole;
use Filament\Auth\Pages\Login;
use Filament\Facades\Filament;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;

beforeEach(fn () => Filament::setCurrentPanel('admin'));

it('logs a successful admin sign-in once', function () {
    $user = staffUser(AdminRole::Recruiter, twoFactor: false);

    Livewire::test(Login::class)
        ->fillForm(['email' => $user->email, 'password' => 'password'])
        ->call('authenticate')
        ->assertHasNoFormErrors();

    $this->assertAuthenticatedAs($user);

    $activity = Activity::inLog(LogAdminAuthentication::LOG)->where('event', 'login')->sole();

    expect($activity->causer->is($user))->toBeTrue()
        ->and($activity->properties)->toHaveKeys(['ip', 'user_agent']);
});

it('logs a failed sign-in without storing the password', function () {
    $user = staffUser(AdminRole::ContentEditor);

    Livewire::test(Login::class)
        ->fillForm(['email' => $user->email, 'password' => 'wrong-password'])
        ->call('authenticate')
        ->assertHasFormErrors(['email']);

    $this->assertGuest();

    $activity = Activity::inLog(LogAdminAuthentication::LOG)->where('event', 'login_failed')->sole();

    expect($activity->properties['email'])->toBe($user->email)
        ->and(json_encode($activity->properties))->not->toContain('wrong-password');
});

it('asks a 2FA user for a code before signing them in', function () {
    $user = staffUser(AdminRole::SuperAdmin, twoFactor: true);

    Livewire::test(Login::class)
        ->fillForm(['email' => $user->email, 'password' => 'password'])
        ->call('authenticate');

    $this->assertGuest();
    expect(Activity::inLog(LogAdminAuthentication::LOG)->where('event', 'login')->count())->toBe(0);
});

it('logs a sign-out', function () {
    $user = staffUser(AdminRole::Recruiter);

    $this->actingAs($user)->post(Filament::getLogoutUrl());

    $this->assertGuest();
    expect(Activity::inLog(LogAdminAuthentication::LOG)->where('event', 'logout')->sole()->causer->is($user))->toBeTrue();
});
