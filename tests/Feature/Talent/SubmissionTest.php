<?php

use App\Http\Middleware\CaptureUtm;
use App\Livewire\TalentRegistration;
use App\Mail\CandidateVerificationMail;
use App\Models\Application;
use App\Models\Candidate;
use App\Models\Consent;
use App\Models\JobRole;
use App\Models\Skill;
use App\Services\Turnstile;
use App\Support\Talent\ApplicationStatus;
use App\Support\Talent\CandidateStatus;
use App\Support\Talent\ConsentType;
use App\Support\Talent\RegistrationOutcome;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;

beforeEach(function () {
    Storage::fake('cvs');
    Storage::fake('public');
    Mail::fake();
});

describe('a new candidate', function () {
    // Phase 11 addition: Submit registers the person, then the optional steps 4 and 5 follow.
    it('is saved as pending and moves on to the optional steps', function () {
        filledTalentForm(['email' => 'Ada@Example.com'])
            ->call('submit')
            ->assertHasNoErrors()
            ->assertNoRedirect()
            ->assertSet('step', 4);

        $candidate = Candidate::sole();

        expect($candidate->email)->toBe('ada@example.com')
            ->and($candidate->name)->toBe('Ada Lovelace')
            ->and($candidate->phone)->toBe('+4915123456789')
            ->and($candidate->country)->toBe('DE')
            ->and($candidate->city)->toBe('Berlin')
            ->and($candidate->discipline->value)->toBe('data_analysis')
            ->and($candidate->experience_level->value)->toBe('mid')
            ->and($candidate->work_arrangement->value)->toBe('hybrid')
            ->and($candidate->availability->value)->toBe('one_month')
            ->and($candidate->preferred_locale)->toBe('en')
            ->and($candidate->status)->toBe(CandidateStatus::Pending)
            ->and($candidate->email_verified_at)->toBeNull()
            ->and($candidate->isVerified())->toBeFalse();
    });

    it('stores the CV on the private disk under a random name', function () {
        filledTalentForm()->call('submit')->assertHasNoErrors();

        $candidate = Candidate::sole();

        expect($candidate->cv_path)->toMatch('/^[A-Za-z0-9]{40}\.pdf$/')
            ->and($candidate->cv_original_name)->toBe('my-cv.pdf')
            ->and($candidate->cv_size)->toBeGreaterThan(0)
            ->and(Storage::disk('public')->allFiles())->toBeEmpty();

        Storage::disk('cvs')->assertExists($candidate->cv_path);
    });

    // Phase 9: PDF only.
    it('refuses to submit with a Word CV', function () {
        filledTalentForm(['cv' => UploadedFile::fake()->createWithContent('cv.docx', docxBytes())])
            ->call('submit')
            ->assertHasErrors(['cv']);

        expect(Candidate::count())->toBe(0)
            ->and(Storage::disk('cvs')->allFiles())->toBe([]);
    });

    it('links the skills, adding new ones unapproved', function () {
        Skill::factory()->approved()->create(['name' => 'SQL']);

        filledTalentForm(['skills' => ['SQL', 'Power BI']])->call('submit')->assertHasNoErrors();

        expect(Candidate::sole()->skills->pluck('name')->sort()->values()->all())->toBe(['Power BI', 'SQL'])
            ->and(Skill::count())->toBe(2)
            ->and(Skill::where('name', 'SQL')->value('is_approved'))->toBeTrue()
            ->and(Skill::where('name', 'Power BI')->value('is_approved'))->toBeFalse();
    });

    it('saves the talent pool consent with wording version and timestamps', function () {
        $this->freezeSecond();

        filledTalentForm(['preferredLocale' => 'de'])->call('submit')->assertHasNoErrors();

        $consent = Consent::sole();

        expect($consent->candidate_id)->toBe(Candidate::sole()->id)
            ->and($consent->type)->toBe(ConsentType::TalentPool)
            ->and($consent->job_role_id)->toBeNull()
            ->and($consent->wording_version)->toBe(config('talent.consent.version'))
            ->and($consent->locale)->toBe('de')
            ->and($consent->granted_at->equalTo(now()))->toBeTrue()
            ->and($consent->expires_at->equalTo(now()->addMonthsNoOverflow(24)))->toBeTrue()
            ->and($consent->withdrawn_at)->toBeNull()
            // Phase 8: no role means one general Talent Network application (for the board).
            ->and(Application::sole()->is_general)->toBeTrue();
    });

    it('applies for a role with both consents as separate rows', function () {
        $this->freezeSecond();
        $role = JobRole::factory()->create(['title' => ['en' => 'Data Analyst', 'de' => 'Datenanalyst']]);

        filledTalentForm(['consentApplication' => true, 'consentTalentPool' => true], ['role' => $role->slug])
            ->call('submit')
            ->assertHasNoErrors();

        $candidate = Candidate::sole();
        $application = Consent::where('type', ConsentType::Application)->sole();

        expect($candidate->consents)->toHaveCount(2)
            ->and($application->job_role_id)->toBe($role->id)
            ->and($application->expires_at->equalTo(now()->addMonthsNoOverflow(6)))->toBeTrue()
            ->and(Consent::where('type', ConsentType::TalentPool)->sole()->expires_at->equalTo(now()->addMonthsNoOverflow(24)))->toBeTrue();

        $applied = Application::sole();

        expect($applied->candidate_id)->toBe($candidate->id)
            ->and($applied->job_role_id)->toBe($role->id)
            ->and($applied->role_title)->toBe('Data Analyst')
            ->and($applied->status)->toBe(ApplicationStatus::New)
            ->and($applied->applied_at->equalTo(now()))->toBeTrue();
    });

    it('applies for a role without joining the talent pool', function () {
        $role = JobRole::factory()->create();

        filledTalentForm(['consentApplication' => true, 'consentTalentPool' => false], ['role' => $role->slug])
            ->call('submit')
            ->assertHasNoErrors();

        expect(Consent::sole()->type)->toBe(ConsentType::Application)
            ->and(Application::count())->toBe(1);
    });

    it('queues the confirmation email in the chosen language', function () {
        filledTalentForm(['preferredLocale' => 'de'])->call('submit');

        Mail::assertQueued(CandidateVerificationMail::class, fn (CandidateVerificationMail $mail) => $mail->hasTo('ada@example.com')
            && $mail->locale === 'de'
            && $mail->outcome === RegistrationOutcome::Created);
        Mail::assertNothingSent();
    });

    it('sends German visitors to the German thank-you page', function () {
        App::setLocale('de');

        filledTalentForm()->call('submit')->call('skip')->call('skip')->assertRedirect(url(localizedPath('join_thanks', 'de')));
    });
});

describe('the confirmation email', function () {
    it('has the signed link, in the chosen language', function (RegistrationOutcome $outcome, string $variant) {
        $candidate = Candidate::factory()->create(['name' => 'Ada Lovelace', 'preferred_locale' => 'de']);
        $mail = (new CandidateVerificationMail($candidate, $outcome))->locale('de');

        // Text from the editable template (Phase 6); defaults in lang/de/email_templates.php.
        $mail->assertHasSubject(__("email_templates.talent_verification_{$variant}.subject", [], 'de'));
        $mail->assertSeeInHtml(__("email_templates.talent_verification_{$variant}.button_label", [], 'de'));
        $mail->assertSeeInHtml('Hallo Ada,');
        $mail->assertSeeInHtml('/talent/verify/'.$candidate->id.'?');
        $mail->assertSeeInHtml('signature=');
    })->with([
        'new profile' => [RegistrationOutcome::Created, 'new'],
        'existing, not yet confirmed' => [RegistrationOutcome::Updated, 'existing'],
        'existing, confirmed' => [RegistrationOutcome::PendingConfirmation, 'existing'],
    ]);
});

describe('UTM source', function () {
    it('saves UTM parameters from the form page address', function () {
        filledTalentForm([], ['utm_source' => 'linkedin', 'utm_medium' => 'social', 'utm_campaign' => 'spring-2027', 'other' => 'x'])
            ->call('submit')
            ->assertHasNoErrors();

        expect(Candidate::sole()->source)->toMatchArray([
            'utm_source' => 'linkedin',
            'utm_medium' => 'social',
            'utm_campaign' => 'spring-2027',
        ])->not->toHaveKey('other');
    });

    it('remembers UTM parameters from an earlier page of the visit', function () {
        $this->useLocale('en')->get(localizedPath('careers', 'en').'?utm_source=newsletter&utm_campaign=june')->assertOk();

        expect(session(CaptureUtm::SESSION_KEY))->toMatchArray(['utm_source' => 'newsletter', 'utm_campaign' => 'june']);

        filledTalentForm()->call('submit')->assertHasNoErrors();

        expect(Candidate::sole()->source)->toMatchArray(['utm_source' => 'newsletter', 'utm_campaign' => 'june']);
    });

    it('leaves the source empty without UTM parameters', function () {
        filledTalentForm()->call('submit');

        expect(Candidate::sole()->source)->toBeNull();
    });

    it('cannot be changed from the browser', function () {
        Livewire::test(TalentRegistration::class)->set('source', ['utm_source' => 'forged']);
    })->throws(CannotUpdateLockedPropertyException::class);
});

describe('a duplicate email', function () {
    it('updates a profile that is not confirmed yet', function () {
        $existing = Candidate::factory()->withCv('old-cv.pdf')->create([
            'email' => 'ada@example.com',
            'name' => 'Old Name',
            'source' => ['utm_source' => 'first-visit'],
        ]);
        Storage::disk('cvs')->put('old-cv.pdf', 'old');

        filledTalentForm(['email' => 'ADA@example.com'], ['utm_source' => 'second-visit'])
            ->call('submit')
            ->assertHasNoErrors()
            ->assertSet('step', 4);

        $candidate = Candidate::sole();

        expect($candidate->id)->toBe($existing->id)
            ->and($candidate->name)->toBe('Ada Lovelace')
            ->and($candidate->source)->toBe(['utm_source' => 'first-visit'])
            ->and($candidate->cv_path)->not->toBe('old-cv.pdf');

        Storage::disk('cvs')->assertMissing('old-cv.pdf');
        Storage::disk('cvs')->assertExists($candidate->cv_path);
        Mail::assertQueued(CandidateVerificationMail::class, fn ($mail) => $mail->outcome === RegistrationOutcome::Updated);
    });

    it('holds changes to a confirmed profile until the owner confirms them', function () {
        $existing = Candidate::factory()->verified()->withCv('old-cv.pdf')->create(['email' => 'ada@example.com', 'name' => 'Old Name']);
        Storage::disk('cvs')->put('old-cv.pdf', 'old');

        filledTalentForm()->call('submit')->assertHasNoErrors();

        $candidate = Candidate::sole();

        expect($candidate->name)->toBe('Old Name')
            ->and($candidate->cv_path)->toBe('old-cv.pdf')
            ->and($candidate->pending_update)->not->toBeNull()
            ->and($candidate->consents)->toHaveCount(0);

        Storage::disk('cvs')->assertExists($candidate->pending_update['cv']['path']);
        Mail::assertQueued(CandidateVerificationMail::class, fn ($mail) => $mail->outcome === RegistrationOutcome::PendingConfirmation);

        $this->get(CandidateVerificationMail::url($candidate))->assertSessionHas('talent_confirmation', 'updated');

        $candidate->refresh();

        expect($candidate->id)->toBe($existing->id)
            ->and($candidate->name)->toBe('Ada Lovelace')
            ->and($candidate->pending_update)->toBeNull()
            ->and($candidate->consents)->toHaveCount(1);

        // Phase 11: a confirmed candidate's earlier CV is kept in the CV history.
        Storage::disk('cvs')->assertExists('old-cv.pdf');
        expect($candidate->cv_path)->not->toBe('old-cv.pdf')
            ->and($candidate->cvVersions()->sole()->path)->toBe('old-cv.pdf');
    });

    it('replaces an earlier held submission and its CV', function () {
        Candidate::factory()->verified()->create(['email' => 'ada@example.com']);

        filledTalentForm()->call('submit');
        $firstCv = Candidate::sole()->pending_update['cv']['path'];

        // A new visit (Phase 11: the session would otherwise reopen the optional steps).
        session()->forget(TalentRegistration::REGISTERED_SESSION);
        filledTalentForm(['name' => 'Ada King'])->call('submit');

        expect(Candidate::sole()->pending_update['attributes']['name'])->toBe('Ada King');
        Storage::disk('cvs')->assertMissing($firstCv);
    });

    it('keeps one application per role', function () {
        $role = JobRole::factory()->create();

        filledTalentForm(['consentApplication' => true], ['role' => $role->slug])->call('submit')->assertHasNoErrors();
        session()->forget(TalentRegistration::REGISTERED_SESSION); // a new visit (Phase 11)
        filledTalentForm(['consentApplication' => true], ['role' => $role->slug])->call('submit')->assertHasNoErrors();

        expect(Candidate::count())->toBe(1)
            ->and(Application::count())->toBe(1);
    });

    it('shows everyone the same thank-you page', function () {
        Candidate::factory()->verified()->create(['email' => 'ada@example.com']);

        filledTalentForm()->call('submit')->assertSet('step', 4)->call('skip')->call('skip')->assertRedirect(url(localizedPath('join_thanks', 'en')));
    });
});

describe('spam protection', function () {
    it('saves nothing when the hidden honeypot field is filled in', function () {
        filledTalentForm(['website' => 'https://spam.example'])
            ->call('submit')
            ->assertRedirect(url(localizedPath('join_thanks', 'en')));

        expect(Candidate::count())->toBe(0);
        Mail::assertNothingQueued();
        expect(Storage::disk('cvs')->allFiles())->toBeEmpty();
    });

    it('limits submissions per connection', function () {
        foreach (range(1, config('talent.rate_limit.attempts')) as $attempt) {
            RateLimiter::hit('talent-form:127.0.0.1', 600);
        }

        filledTalentForm()->call('submit')->assertHasErrors('form');

        expect(Candidate::count())->toBe(0);
    });

    it('rejects a failed Turnstile check', function () {
        config(['services.turnstile.site_key' => 'site', 'services.turnstile.secret_key' => 'secret']);
        Http::fake([Turnstile::VERIFY_URL => Http::response(['success' => false])]);

        filledTalentForm(['turnstileToken' => 'token'])
            ->call('submit')
            ->assertHasErrors('turnstile')
            ->assertDispatched('talent-turnstile-reset')
            ->assertSet('turnstileToken', '');

        expect(Candidate::count())->toBe(0);
    });

    it('accepts a passed Turnstile check', function () {
        config(['services.turnstile.site_key' => 'site', 'services.turnstile.secret_key' => 'secret']);
        Http::fake([Turnstile::VERIFY_URL => Http::response(['success' => true])]);

        filledTalentForm(['turnstileToken' => 'token'])->call('submit')->assertHasNoErrors();

        expect(Candidate::count())->toBe(1);
    });
});
