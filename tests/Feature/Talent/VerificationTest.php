<?php

use App\Mail\CandidateVerificationMail;
use App\Models\Candidate;
use App\Models\JobRole;
use App\Support\Talent\ApplicationStatus;
use App\Support\Talent\CandidateStatus;
use Illuminate\Support\Facades\URL;

it('activates the profile from the emailed link', function () {
    $candidate = Candidate::factory()->create();
    $application = $candidate->applications()->create([
        'job_role_id' => JobRole::factory()->create()->id,
        'role_title' => 'Data Analyst',
        'status' => ApplicationStatus::New,
        'applied_at' => now(),
    ]);

    $this->get(CandidateVerificationMail::url($candidate))
        ->assertRedirect(url(localizedPath('join_confirmed', 'en')))
        ->assertSessionHas('talent_confirmation', 'activated')
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow');

    $candidate->refresh();

    expect($candidate->status)->toBe(CandidateStatus::Active)
        ->and($candidate->email_verified_at)->not->toBeNull()
        ->and($application->refresh()->status)->toBe(ApplicationStatus::Received);
});

it('sends the candidate to the confirmation page in their language', function () {
    $candidate = Candidate::factory()->create(['preferred_locale' => 'de']);

    $this->get(CandidateVerificationMail::url($candidate))
        ->assertRedirect(url(localizedPath('join_confirmed', 'de')))
        ->assertSessionHas('talent_confirmation', 'activated');
});

it('says so when the link is used again', function () {
    $candidate = Candidate::factory()->create();
    $url = CandidateVerificationMail::url($candidate);

    $this->get($url)->assertSessionHas('talent_confirmation', 'activated');
    $this->get($url)->assertSessionHas('talent_confirmation', 'already');
});

it('rejects links that are expired, altered or unsigned', function (Closure $link) {
    $candidate = Candidate::factory()->create();

    $this->get($link($candidate))->assertSessionHas('talent_confirmation', 'invalid');

    expect($candidate->refresh()->status)->toBe(CandidateStatus::Pending)
        ->and($candidate->email_verified_at)->toBeNull();
})->with([
    'expired' => function (Candidate $candidate) {
        $url = CandidateVerificationMail::url($candidate);
        test()->travel(config('talent.verification_days') + 1)->days();

        return $url;
    },
    'other candidate' => fn (Candidate $candidate) => str_replace(
        "/talent/verify/{$candidate->id}?",
        '/talent/verify/'.Candidate::factory()->create()->id.'?',
        CandidateVerificationMail::url($candidate),
    ),
    'wrong hash' => fn (Candidate $candidate) => URL::temporarySignedRoute('talent.verify', now()->addDay(), [
        'candidate' => $candidate->id,
        'hash' => sha1('someone@else.example'),
    ]),
    'unsigned' => fn (Candidate $candidate) => route('talent.verify', ['candidate' => $candidate->id, 'hash' => $candidate->verificationHash()]),
    'unknown candidate' => fn (Candidate $candidate) => URL::temporarySignedRoute('talent.verify', now()->addDay(), ['candidate' => 999999, 'hash' => 'x']),
    'not a number' => fn (Candidate $candidate) => URL::temporarySignedRoute('talent.verify', now()->addDay(), ['candidate' => 'abc', 'hash' => 'x']),
]);

it('does not let an older link apply newer held changes', function () {
    $candidate = Candidate::factory()->verified()->create(['name' => 'Ada Lovelace']);
    $candidate->update(['pending_update' => ['submitted_at' => now()->subDay()->toIso8601String(), 'attributes' => ['name' => 'First change']]]);
    $olderLink = CandidateVerificationMail::url($candidate);

    $candidate->update(['pending_update' => ['submitted_at' => now()->toIso8601String(), 'attributes' => ['name' => 'Someone else']]]);

    $this->get($olderLink)->assertSessionHas('talent_confirmation', 'invalid');

    expect($candidate->refresh()->name)->toBe('Ada Lovelace')
        ->and($candidate->pending_update)->not->toBeNull();
});

it('is rate limited', function () {
    $candidate = Candidate::factory()->create();

    foreach (range(1, 20) as $attempt) {
        $this->get('/talent/verify/'.$candidate->id);
    }

    $this->get('/talent/verify/'.$candidate->id)->assertTooManyRequests();
});
