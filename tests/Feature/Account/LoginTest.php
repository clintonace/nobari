<?php

use App\Models\Candidate;
use App\Support\AdminRole;
use Illuminate\Support\Facades\Auth;

/*
| Candidate login (Phase 11): Laravel Fortify on the "candidate" guard,
| separate from the staff "web" guard used by /admin.
*/

beforeEach(fn () => $this->useLocale('en'));

it('shows the login page in both languages, never indexed or cached', function (string $locale) {
    $this->useLocale($locale)
        ->get(accountUrl('account_login', $locale))
        ->assertOk()
        ->assertSee(__('account.login.title', [], $locale))
        ->assertSee(__('account.login.set_password', [], $locale))
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
        ->assertHeader('Cache-Control', 'no-store, private');
})->with('locales');

it('logs a candidate in and opens the dashboard', function () {
    $candidate = accountCandidate(['name' => 'Ada Lovelace']);

    $this->post(route('login.store'), ['email' => $candidate->email, 'password' => ACCOUNT_PASSWORD])
        ->assertRedirect(accountUrl('account'));

    $this->assertAuthenticatedAs($candidate, 'candidate');
    $this->assertGuest('web');
    expect($candidate->refresh()->last_login_at)->not->toBeNull();

    $this->get(accountUrl('account'))->assertOk()->assertSee('Hello Ada');
});

it('accepts the email address in any case', function () {
    $candidate = accountCandidate(['email' => 'ada@example.com']);

    $this->post(route('login.store'), ['email' => ' ADA@Example.com', 'password' => ACCOUNT_PASSWORD]);

    $this->assertAuthenticatedAs($candidate, 'candidate');
});

it('refuses a wrong password', function () {
    $candidate = accountCandidate();

    $this->from(accountUrl('account_login'))
        ->post(route('login.store'), ['email' => $candidate->email, 'password' => 'wrong-password-1'])
        ->assertRedirect(accountUrl('account_login'))
        ->assertSessionHasErrors(['email' => __('auth.failed')]);

    $this->assertGuest('candidate');
});

it('refuses candidates who have not confirmed their email, are anonymised or have no password', function (array $attributes) {
    $candidate = Candidate::factory()->create($attributes + ['password' => ACCOUNT_PASSWORD]);

    $this->post(route('login.store'), ['email' => $candidate->email, 'password' => ACCOUNT_PASSWORD])
        ->assertSessionHasErrors('email');

    $this->assertGuest('candidate');
})->with([
    'unconfirmed' => [['email_verified_at' => null]],
    'anonymised' => [['email_verified_at' => now(), 'anonymised_at' => now()]],
    'no password' => [['email_verified_at' => now(), 'password' => null]],
]);

it('logs out a candidate who is anonymised while logged in', function () {
    $candidate = accountCandidate();
    $this->actingAs($candidate, 'candidate')->get(accountUrl('account'))->assertOk();

    $candidate->forceFill(['anonymised_at' => now()])->save();
    Auth::forgetGuards();

    $this->get(accountUrl('account'))->assertRedirect(accountUrl('account_login'));
});

it('slows down repeated wrong passwords', function () {
    $candidate = accountCandidate();

    foreach (range(1, 5) as $attempt) {
        $this->post(route('login.store'), ['email' => $candidate->email, 'password' => 'wrong-password-1']);
    }

    $this->post(route('login.store'), ['email' => $candidate->email, 'password' => ACCOUNT_PASSWORD])
        ->assertSessionHasErrors('email');

    $this->assertGuest('candidate');
    expect(session('errors')->first('email'))->toContain(explode(':seconds', __('auth.throttle'))[0]);
});

it('sends guests to the login, then back to the page they wanted', function () {
    $candidate = accountCandidate();

    $this->get(accountUrl('account_applications'))->assertRedirect(accountUrl('account_login'));

    $this->post(route('login.store'), ['email' => $candidate->email, 'password' => ACCOUNT_PASSWORD])
        ->assertRedirect(accountUrl('account_applications'));
});

it('never sends a candidate to the admin after logging in', function () {
    $candidate = accountCandidate();

    $this->get('/admin')->assertRedirect();
    session()->put('url.intended', url('/admin'));

    $this->post(route('login.store'), ['email' => $candidate->email, 'password' => ACCOUNT_PASSWORD])
        ->assertRedirect(accountUrl('account'));
});

it('sends a logged-in candidate from the login page to the dashboard', function () {
    $this->actingAs(accountCandidate(), 'candidate')
        ->get(accountUrl('account_login'))
        ->assertRedirect(accountUrl('account'));
});

describe('separate guards', function () {
    it('does not let staff into the candidate dashboard', function () {
        $this->actingAs(staffUser(AdminRole::SuperAdmin))
            ->get(accountUrl('account'))
            ->assertRedirect(accountUrl('account_login'));
    });

    it('does not let candidates into the admin', function () {
        $this->actingAs(accountCandidate(), 'candidate')
            ->get('/admin')
            ->assertRedirect(url('/admin/login'));

        $this->assertGuest('web');
    });

    it('does not log a staff member in with a candidate login on the same address', function () {
        $staff = staffUser(AdminRole::Recruiter);
        $candidate = accountCandidate(['email' => $staff->email]);

        $this->post(route('login.store'), ['email' => $staff->email, 'password' => ACCOUNT_PASSWORD]);

        $this->assertAuthenticatedAs($candidate, 'candidate');
        $this->assertGuest('web');
    });

    it('does not accept a staff password on the candidate login', function () {
        $staff = staffUser(AdminRole::Recruiter);

        $this->post(route('login.store'), ['email' => $staff->email, 'password' => 'password'])
            ->assertSessionHasErrors('email');

        $this->assertGuest('candidate');
    });

    it('logs the candidate out but leaves the staff login alone', function () {
        $staff = staffUser(AdminRole::Recruiter);
        $candidate = accountCandidate();

        $this->actingAs($staff)->actingAs($candidate, 'candidate')
            ->post(accountUrl('account_logout'))
            ->assertRedirect(accountUrl('account_login'));

        $this->assertGuest('candidate');
        $this->assertAuthenticatedAs($staff, 'web');
    });
});
