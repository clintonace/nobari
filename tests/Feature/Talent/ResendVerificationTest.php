<?php

use App\Livewire\ResendVerification;
use App\Livewire\TalentRegistration;
use App\Mail\CandidateVerificationMail;
use App\Models\Candidate;
use App\Support\Talent\RegistrationOutcome;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

/*
| Phase 11 addition: "Resend the email" on the Talent Network thanks page.
| Only for the visitor who just submitted (the submission is in the server
| session), rate limited, and the same message whether or not an email went
| out, so the page never reveals what an address holds.
*/

beforeEach(function () {
    Storage::fake('cvs');
    Storage::fake('public');
    Mail::fake();
});

function resendFor(Candidate $candidate, RegistrationOutcome $outcome = RegistrationOutcome::Created): void
{
    session()->put(TalentRegistration::RESEND_SESSION, ['candidate' => $candidate->id, 'outcome' => $outcome->value]);
}

it('remembers the submission for the button when the form ends', function () {
    filledTalentForm()
        ->call('submit')
        ->call('skip')
        ->call('skip')
        ->assertRedirect(url(localizedPath('join_thanks', 'en')));

    expect(session(TalentRegistration::RESEND_SESSION))
        ->toBe(['candidate' => Candidate::sole()->id, 'outcome' => RegistrationOutcome::Created->value]);
});

it('shows the button on the thanks page after a submission, in both languages', function (string $locale, string $label) {
    resendFor(Candidate::factory()->create());

    $this->useLocale($locale)
        ->get(localizedPath('join_thanks', $locale))
        ->assertOk()
        ->assertSeeLivewire(ResendVerification::class)
        ->assertSee($label);
})->with([
    'English' => ['en', 'Resend the email'],
    'German' => ['de', 'E-Mail erneut senden'],
]);

it('hides the button when the page is opened without a submission', function () {
    $this->useLocale('en')
        ->get(localizedPath('join_thanks', 'en'))
        ->assertOk()
        ->assertDontSee('Resend the email')
        ->assertSee(e(__('talent.thanks.missing')), false);
});

it('sends the confirmation email again to a profile that is not confirmed yet', function () {
    $candidate = Candidate::factory()->create(['email' => 'ada@example.com', 'preferred_locale' => 'de']);
    resendFor($candidate);

    Livewire::test(ResendVerification::class)
        ->call('resend')
        ->assertSet('status', 'sent');

    Mail::assertQueued(CandidateVerificationMail::class, fn (CandidateVerificationMail $mail) => $mail->hasTo('ada@example.com')
        && $mail->outcome === RegistrationOutcome::Created
        && $mail->locale === 'de');
});

it('sends the held-changes email for a confirmed profile with changes waiting', function () {
    $candidate = Candidate::factory()->verified()->create([
        'pending_update' => ['submitted_at' => now()->toIso8601String(), 'attributes' => ['name' => 'Ada Byron']],
    ]);
    resendFor($candidate, RegistrationOutcome::PendingConfirmation);

    Livewire::test(ResendVerification::class)->call('resend')->assertSet('status', 'sent');

    Mail::assertQueued(CandidateVerificationMail::class, fn ($mail) => $mail->outcome === RegistrationOutcome::PendingConfirmation);
});

it('sends nothing once there is nothing to confirm, with the same message', function () {
    resendFor(Candidate::factory()->verified()->create(), RegistrationOutcome::PendingConfirmation);

    Livewire::test(ResendVerification::class)->call('resend')->assertSet('status', 'sent');

    Mail::assertNothingQueued();
});

it('waits a minute between emails', function () {
    resendFor(Candidate::factory()->create());

    Livewire::test(ResendVerification::class)
        ->call('resend')
        ->assertSet('status', 'sent')
        ->call('resend')
        ->assertSet('status', 'wait')
        ->assertSee('You can ask again in');

    Mail::assertQueuedCount(1);

    $this->travel(config('talent.resend.cooldown_seconds') + 1)->seconds();

    Livewire::test(ResendVerification::class)->call('resend')->assertSet('status', 'sent');

    Mail::assertQueuedCount(2);
});

it('stops after the hourly limit', function () {
    resendFor(Candidate::factory()->create());
    $component = Livewire::test(ResendVerification::class);

    foreach (range(1, config('talent.resend.attempts')) as $attempt) {
        $component->call('resend')->assertSet('status', 'sent');
        $this->travel(config('talent.resend.cooldown_seconds') + 1)->seconds();
    }

    $component->call('resend')
        ->assertSet('status', 'limit')
        ->assertSee('Try again in');

    Mail::assertQueuedCount(config('talent.resend.attempts'));
});

it('does nothing without a submission in the session', function () {
    Livewire::test(ResendVerification::class)
        ->call('resend')
        ->assertSet('status', '');

    Mail::assertNothingQueued();
});
