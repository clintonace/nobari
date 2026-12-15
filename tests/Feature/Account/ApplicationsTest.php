<?php

use App\Mail\CandidateAcknowledgementMail;
use App\Mail\RecruiterAlertMail;
use App\Models\Application;
use App\Models\Consent;
use App\Models\JobRole;
use App\Support\Account\ApplicationProgress;
use App\Support\Talent\ApplicationStatus;
use App\Support\Talent\ConsentType;
use Illuminate\Support\Facades\Mail;

/*
| "My applications" and Quick apply (Phase 11).
*/

beforeEach(fn () => $this->useLocale('en'));

describe('my applications', function () {
    it('maps every internal status to a candidate-friendly stage', function (ApplicationStatus $status, ApplicationProgress $progress) {
        expect(ApplicationProgress::for($status))->toBe($progress)
            ->and($progress->label('en'))->not->toBe("account.progress.{$progress->value}.label")
            ->and($progress->label('de'))->not->toBe("account.progress.{$progress->value}.label")
            ->and($progress->explanation('de'))->not->toBe($progress->explanation('en'));
    })->with([
        [ApplicationStatus::New, ApplicationProgress::Received],
        [ApplicationStatus::Received, ApplicationProgress::Received],
        [ApplicationStatus::UnderReview, ApplicationProgress::InReview],
        [ApplicationStatus::Shortlisted, ApplicationProgress::Shortlisted],
        [ApplicationStatus::Assessment, ApplicationProgress::Assessment],
        [ApplicationStatus::Interview, ApplicationProgress::Interview],
        [ApplicationStatus::Selected, ApplicationProgress::Offer],
        [ApplicationStatus::NotSelected, ApplicationProgress::Closed],
        [ApplicationStatus::TalentPool, ApplicationProgress::TalentPool],
        [ApplicationStatus::Withdrawn, ApplicationProgress::Withdrawn],
    ]);

    it('lists the candidate\'s applications with friendly labels, never internal ones', function () {
        $candidate = accountCandidate();
        $role = JobRole::factory()->create(['title' => ['en' => 'Data Analyst', 'de' => 'Datenanalyst']]);
        $application = $candidate->applications()->create([
            'job_role_id' => $role->id, 'role_title' => 'Data Analyst', 'status' => ApplicationStatus::NotSelected, 'applied_at' => now(),
        ]);
        Application::generalFor($candidate);

        $this->actingAs($candidate, 'candidate')
            ->get(accountUrl('account_applications'))
            ->assertOk()
            ->assertSee('Data Analyst')
            ->assertSee(__('account.applications.general'))
            ->assertSee(__('account.progress.closed.label'))
            ->assertSee(__('account.progress.closed.text'))
            ->assertDontSee(ApplicationStatus::NotSelected->label());

        expect($application->exists)->toBeTrue();
    });

    it('shows the German page with German labels', function () {
        $candidate = accountCandidate();
        recruitmentApplication(ApplicationStatus::Interview, role: JobRole::factory()->create())->update(['candidate_id' => $candidate->id]);

        $this->useLocale('de')->actingAs($candidate, 'candidate')
            ->get(accountUrl('account_applications', 'de'))
            ->assertOk()
            ->assertSee(__('account.progress.interview.label', [], 'de'))
            ->assertSee('aria-current="step"', false);
    });

    it('says when there are none', function () {
        $this->actingAs(accountCandidate(), 'candidate')
            ->get(accountUrl('account_applications'))
            ->assertSee(__('account.applications.empty'));
    });
});

describe('quick apply', function () {
    beforeEach(fn () => Mail::fake());

    it('sends guests to the login first', function () {
        $role = JobRole::factory()->create();

        $this->get(accountUrl('account_apply', 'en', ['slug' => $role->slug]))->assertRedirect(accountUrl('account_login'));
    });

    it('is linked from the role page', function () {
        $role = JobRole::factory()->create();

        $this->get($role->publicUrl('en'))
            ->assertOk()
            ->assertSee(accountUrl('account_apply', 'en', ['slug' => $role->slug]))
            ->assertSee(__('account.apply.quick'));
    });

    it('applies with the saved profile, records the consent and sends the emails', function () {
        $candidate = accountCandidate(['cv_path' => 'cv.pdf', 'cv_original_name' => 'ada.pdf', 'preferred_locale' => 'de']);
        $role = JobRole::factory()->create(['title' => ['en' => 'Data Analyst']]);

        $this->actingAs($candidate, 'candidate')
            ->get(accountUrl('account_apply', 'en', ['slug' => $role->slug]))
            ->assertOk()
            ->assertSee('Apply: Data Analyst')
            ->assertSee('ada.pdf');

        $this->post(accountUrl('account_apply', 'en', ['slug' => $role->slug]), ['consent' => '1'])
            ->assertRedirect(accountUrl('account_applications'))
            ->assertSessionHas('status');

        $application = $candidate->applications()->sole();
        $consent = Consent::sole();

        expect($application->job_role_id)->toBe($role->id)
            ->and($application->status)->toBe(ApplicationStatus::Received)
            ->and($consent->type)->toBe(ConsentType::Application)
            ->and($consent->job_role_id)->toBe($role->id)
            ->and($consent->expires_at)->not->toBeNull();

        Mail::assertQueued(CandidateAcknowledgementMail::class, fn ($mail) => $mail->hasTo($candidate->email) && $mail->locale === 'de');
        Mail::assertQueued(RecruiterAlertMail::class);
    });

    it('needs the consent', function () {
        $candidate = accountCandidate(['cv_path' => 'cv.pdf']);
        $role = JobRole::factory()->create();

        $this->actingAs($candidate, 'candidate')
            ->post(accountUrl('account_apply', 'en', ['slug' => $role->slug]))
            ->assertSessionHasErrors(['consent' => __('account.apply.consent_required')]);

        expect(Application::count())->toBe(0);
        Mail::assertNothingQueued();
    });

    it('never applies twice for one role', function () {
        $candidate = accountCandidate(['cv_path' => 'cv.pdf']);
        $role = JobRole::factory()->create();
        $this->actingAs($candidate, 'candidate');

        $this->post(accountUrl('account_apply', 'en', ['slug' => $role->slug]), ['consent' => '1']);
        $this->post(accountUrl('account_apply', 'en', ['slug' => $role->slug]), ['consent' => '1']);

        expect(Application::count())->toBe(1);
        $this->get(accountUrl('account_apply', 'en', ['slug' => $role->slug]))->assertSee(__('account.apply.state.applied.heading'));
    });

    it('explains closed roles and a missing CV, and hides drafts', function () {
        $candidate = accountCandidate(['cv_path' => 'cv.pdf']);
        $this->actingAs($candidate, 'candidate');

        $closed = JobRole::factory()->pastDeadline()->create();
        $this->get(accountUrl('account_apply', 'en', ['slug' => $closed->slug]))->assertOk()->assertSee(__('account.apply.state.closed.heading'));
        $this->post(accountUrl('account_apply', 'en', ['slug' => $closed->slug]), ['consent' => '1']);

        $draft = JobRole::factory()->draft()->create();
        $this->get(accountUrl('account_apply', 'en', ['slug' => $draft->slug]))->assertNotFound();

        $candidate->forceFill(['cv_path' => null])->save();
        $open = JobRole::factory()->create();
        $this->get(accountUrl('account_apply', 'en', ['slug' => $open->slug]))->assertSee(__('account.apply.state.no_cv.heading'));
        $this->post(accountUrl('account_apply', 'en', ['slug' => $open->slug]), ['consent' => '1']);

        expect(Application::count())->toBe(0);
    });
});
