<?php

use App\Livewire\Account\SecuritySettings;
use App\Models\Candidate;
use Laravel\Fortify\Fortify;
use Livewire\Livewire;
use PragmaRX\Google2FA\Google2FA;

/*
| Optional two-step login with an authenticator app (Phase 11, Fortify).
*/

beforeEach(fn () => $this->useLocale('en'));

function currentCode(Candidate $candidate): string
{
    return app(Google2FA::class)->getCurrentOtp(Fortify::currentEncrypter()->decrypt($candidate->refresh()->two_factor_secret));
}

/** A candidate with two-step login switched on and confirmed. */
function twoFactorCandidate(): Candidate
{
    $candidate = accountCandidate();

    Livewire::actingAs($candidate, 'candidate')
        ->test(SecuritySettings::class)
        ->set('twoFactorPassword', ACCOUNT_PASSWORD)
        ->call('enableTwoFactor')
        ->set('code', currentCode($candidate))
        ->call('confirmTwoFactor')
        ->assertHasNoErrors();

    auth()->guard('candidate')->logout();

    // Fortify refuses a code that was already used; the set-up used the current one.
    cache()->flush();

    return $candidate->refresh();
}

it('switches two-step login on: password, QR code, code, recovery codes', function () {
    $candidate = accountCandidate();

    $component = Livewire::actingAs($candidate, 'candidate')
        ->test(SecuritySettings::class)
        ->assertSee(__('account.security.turn_on'))
        ->set('twoFactorPassword', 'wrong-password-1')
        ->call('enableTwoFactor')
        ->assertHasErrors('twoFactorPassword');

    expect($candidate->refresh()->two_factor_secret)->toBeNull();

    $component->set('twoFactorPassword', ACCOUNT_PASSWORD)
        ->call('enableTwoFactor')
        ->assertHasNoErrors()
        ->assertSee(__('account.security.scan'))
        ->assertSeeHtml('<svg');

    expect($candidate->refresh()->two_factor_confirmed_at)->toBeNull();

    $component->set('code', '000000')
        ->call('confirmTwoFactor')
        ->assertHasErrors(['code' => __('account.two_factor.invalid_code')]);

    $component->set('code', currentCode($candidate))
        ->call('confirmTwoFactor')
        ->assertHasNoErrors()
        ->assertSee(__('account.security.recovery_title'));

    expect($candidate->refresh()->two_factor_confirmed_at)->not->toBeNull()
        ->and($candidate->recoveryCodes())->toHaveCount(8);
});

it('does not ask for a code at login until the set-up is confirmed', function () {
    $candidate = accountCandidate();

    Livewire::actingAs($candidate, 'candidate')->test(SecuritySettings::class)
        ->set('twoFactorPassword', ACCOUNT_PASSWORD)->call('enableTwoFactor');
    auth()->guard('candidate')->logout();

    $this->post(route('login.store'), ['email' => $candidate->email, 'password' => ACCOUNT_PASSWORD])
        ->assertRedirect(accountUrl('account'));
});

it('asks for the code after the password, then logs in', function () {
    $candidate = twoFactorCandidate();

    $this->post(route('login.store'), ['email' => $candidate->email, 'password' => ACCOUNT_PASSWORD])
        ->assertRedirect(accountUrl('account_two_factor'));
    $this->assertGuest('candidate');

    $this->get(accountUrl('account_two_factor'))->assertOk()->assertSee(__('account.two_factor.title'));

    $this->post(route('two-factor.login.store'), ['code' => '000000'])
        ->assertRedirect(accountUrl('account_two_factor'))
        ->assertSessionHasErrors(['code' => __('account.two_factor.invalid_code')]);
    $this->assertGuest('candidate');

    $this->post(route('two-factor.login.store'), ['code' => currentCode($candidate)])
        ->assertRedirect(accountUrl('account'));
    $this->assertAuthenticatedAs($candidate, 'candidate');
});

it('accepts a recovery code once', function () {
    $candidate = twoFactorCandidate();
    $code = $candidate->recoveryCodes()[0];

    $this->post(route('login.store'), ['email' => $candidate->email, 'password' => ACCOUNT_PASSWORD]);
    $this->post(route('two-factor.login.store'), ['recovery_code' => $code])->assertRedirect(accountUrl('account'));

    expect($candidate->refresh()->recoveryCodes())->not->toContain($code);
});

it('shows the code page only after the password', function () {
    $this->get(accountUrl('account_two_factor'))->assertRedirect(accountUrl('account_login'));
});

it('switches two-step login off with the password', function () {
    $candidate = twoFactorCandidate();

    Livewire::actingAs($candidate, 'candidate')
        ->test(SecuritySettings::class)
        ->assertSee(__('account.security.turn_off'))
        ->set('twoFactorPassword', ACCOUNT_PASSWORD)
        ->call('disableTwoFactor')
        ->assertHasNoErrors();

    expect($candidate->refresh()->two_factor_secret)->toBeNull()
        ->and($candidate->two_factor_confirmed_at)->toBeNull();
});

it('changes the password with the current one', function () {
    $candidate = accountCandidate();

    Livewire::actingAs($candidate, 'candidate')
        ->test(SecuritySettings::class)
        ->set(['currentPassword' => 'wrong-password-1', 'password' => 'brand-new-pass-9', 'password_confirmation' => 'brand-new-pass-9'])
        ->call('changePassword')
        ->assertHasErrors('currentPassword')
        ->set('currentPassword', ACCOUNT_PASSWORD)
        ->call('changePassword')
        ->assertHasNoErrors()
        ->assertSet('passwordChanged', true);

    expect(password_verify('brand-new-pass-9', $candidate->refresh()->password))->toBeTrue();
});

it('shows the security page with its two parts', function () {
    $this->actingAs(accountCandidate(), 'candidate')
        ->get(accountUrl('account_security'))
        ->assertOk()
        ->assertSee(__('account.security.password_title'))
        ->assertSee(__('account.security.two_factor_title'));
});
