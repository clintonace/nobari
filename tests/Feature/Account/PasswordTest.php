<?php

use App\Mail\CandidatePasswordResetMail;
use App\Mail\CandidateVerificationMail;
use App\Models\Candidate;
use App\Models\EmailLog;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Spatie\Activitylog\Models\Activity;

/*
| Register-by-claim and password reset (Phase 11): a candidate sets the
| dashboard password from the confirmation email, or from a "Set or reset
| your password" email (queued, in their language).
*/

beforeEach(function () {
    Mail::fake();
    $this->useLocale('en');
});

describe('register by claim', function () {
    it('offers a set-password link right after the email is confirmed', function () {
        $candidate = Candidate::factory()->create();

        $response = $this->get(CandidateVerificationMail::url($candidate))
            ->assertSessionHas('talent_confirmation', 'activated')
            ->assertSessionHas('account_claim_url');

        $claimUrl = session('account_claim_url');
        expect($claimUrl)->toStartWith(url('/en/account/password/'));

        $this->get($response->headers->get('Location'))
            ->assertOk()
            ->assertSee(__('account.claim.heading'))
            ->assertSee(e($claimUrl), false);
    });

    it('lets an existing candidate set a password and log in (checklist)', function () {
        $candidate = Candidate::factory()->create(['email' => 'ada@example.com']);
        $this->get(CandidateVerificationMail::url($candidate));
        $claimUrl = session('account_claim_url');

        $this->get($claimUrl)
            ->assertOk()
            ->assertSee(__('account.reset.title'))
            ->assertSee('value="ada@example.com"', false);

        $token = basename(parse_url($claimUrl, PHP_URL_PATH));

        $this->post(route('password.update'), [
            'token' => $token,
            'email' => 'ada@example.com',
            'password' => 'my-new-password-1',
            'password_confirmation' => 'my-new-password-1',
        ])->assertRedirect(accountUrl('account_login'))->assertSessionHas('status', __('account.reset.done'));

        $candidate->refresh();
        expect($candidate->hasPassword())->toBeTrue()
            ->and($candidate->password_set_at)->not->toBeNull()
            ->and(Activity::query()->where('event', 'account_claimed')->where('subject_id', $candidate->id)->exists())->toBeTrue();

        $this->post(route('login.store'), ['email' => 'ada@example.com', 'password' => 'my-new-password-1'])
            ->assertRedirect(accountUrl('account'));
        $this->assertAuthenticatedAs($candidate, 'candidate');
    });

    it('gives the link in the candidate language', function () {
        $candidate = Candidate::factory()->create(['preferred_locale' => 'de']);

        $this->get(CandidateVerificationMail::url($candidate));

        expect(session('account_claim_url'))->toStartWith(url('/de/konto/passwort/'));
    });

    it('offers no link to candidates who already have a password, or for an invalid link', function () {
        $candidate = accountCandidate();

        $this->get(CandidateVerificationMail::url($candidate))->assertSessionMissing('account_claim_url');

        $other = Candidate::factory()->create();
        $this->get(route('talent.verify', ['candidate' => $other->id, 'hash' => 'x']))
            ->assertSessionHas('talent_confirmation', 'invalid')
            ->assertSessionMissing('account_claim_url');
    });
});

describe('set or reset password', function () {
    it('shows the page in both languages', function (string $locale) {
        $this->useLocale($locale)
            ->get(accountUrl('account_forgot', $locale))
            ->assertOk()
            ->assertSee(__('account.forgot.title', [], $locale))
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    })->with('locales');

    it('emails a confirmed candidate a link in their language, queued', function () {
        $candidate = Candidate::factory()->verified()->create(['email' => 'ada@example.com', 'preferred_locale' => 'de']);

        $this->from(accountUrl('account_forgot'))
            ->post(route('password.email'), ['email' => 'ADA@example.com'])
            ->assertRedirect(accountUrl('account_forgot'))
            ->assertSessionHas('status', __('account.forgot.sent'));

        Mail::assertQueued(CandidatePasswordResetMail::class, function (CandidatePasswordResetMail $mail) use ($candidate) {
            $html = $mail->render();

            return $mail->hasTo($candidate->email)
                && $mail->locale === 'de'
                && str_contains($html, url('/de/konto/passwort/'.$mail->token).'?email=ada%40example.com');
        });
        expect(EmailLog::sole()->template)->toBe('account_password');
    });

    it('says the same for unknown and unconfirmed addresses, and sends nothing', function (string $email) {
        Candidate::factory()->create(['email' => 'pending@example.com']);

        $this->from(accountUrl('account_forgot'))
            ->post(route('password.email'), ['email' => $email])
            ->assertSessionHas('status', __('account.forgot.sent'))
            ->assertSessionHasNoErrors();

        Mail::assertNothingQueued();
    })->with(['nobody@example.com', 'pending@example.com']);

    it('needs an email address', function () {
        $this->post(route('password.email'), ['email' => 'not-an-email'])->assertSessionHasErrors('email');
    });

    it('sets a new password from the link and ends other sessions', function () {
        $candidate = accountCandidate(['remember_token' => 'old-token']);
        $token = Password::broker('candidates')->createToken($candidate);

        $this->post(route('password.update'), [
            'token' => $token,
            'email' => $candidate->email,
            'password' => 'another-password-2',
            'password_confirmation' => 'another-password-2',
        ])->assertRedirect(accountUrl('account_login'));

        $candidate->refresh();
        expect(password_verify('another-password-2', $candidate->password))->toBeTrue()
            ->and($candidate->remember_token)->not->toBe('old-token')
            ->and(Activity::query()->where('event', 'password_reset')->exists())->toBeTrue();
    });

    it('refuses a wrong token and weak passwords', function (array $input, string $field) {
        $candidate = accountCandidate();
        $token = Password::broker('candidates')->createToken($candidate);

        $this->post(route('password.update'), $input + [
            'token' => $token,
            'email' => $candidate->email,
            'password' => 'another-password-2',
            'password_confirmation' => 'another-password-2',
        ])->assertSessionHasErrors($field);

        expect(password_verify(ACCOUNT_PASSWORD, $candidate->refresh()->password))->toBeTrue();
    })->with([
        'wrong token' => [['token' => 'not-the-token'], 'email'],
        'too short' => [['password' => 'short1', 'password_confirmation' => 'short1'], 'password'],
        'no number' => [['password' => 'only-letters-here', 'password_confirmation' => 'only-letters-here'], 'password'],
        'not repeated' => [['password_confirmation' => 'something-else-3'], 'password'],
    ]);

    it('keeps candidate and staff reset links apart', function () {
        $candidate = accountCandidate();
        Password::broker('candidates')->createToken($candidate);

        $this->assertDatabaseHas('candidate_password_reset_tokens', ['email' => $candidate->email]);
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $candidate->email]);
    });
});
