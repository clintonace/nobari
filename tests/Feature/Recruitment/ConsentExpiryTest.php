<?php

use App\Mail\ConsentReminderMail;
use App\Models\Candidate;
use App\Models\CandidateNote;
use App\Models\Consent;
use App\Models\EmailLog;
use App\Models\Skill;
use App\Models\Tag;
use App\Services\Recruitment\Anonymiser;
use App\Services\Recruitment\Pipeline;
use App\Services\Recruitment\RecruitmentRefused;
use App\Support\AdminRole;
use App\Support\Talent\ApplicationStatus;
use App\Support\Talent\CandidateStatus;
use App\Support\Talent\ConsentType;
use Database\Seeders\ContentSeeder;
use Database\Seeders\EmailTemplateSeeder;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Spatie\Activitylog\Models\Activity;

beforeEach(function () {
    Mail::fake();
    $this->seed(EmailTemplateSeeder::class);
});

/** A Talent Network consent for $candidate that ends at $expiresAt. */
function talentPoolConsent(Candidate $candidate, DateTimeInterface $expiresAt, array $attributes = []): Consent
{
    return $candidate->consents()->create($attributes + [
        'type' => ConsentType::TalentPool,
        'wording_version' => 'v1',
        'locale' => 'en',
        'granted_at' => now()->subMonths(23),
        'expires_at' => $expiresAt,
    ]);
}

describe('the reminder', function () {
    it('emails candidates 30 days before their consent ends, once', function () {
        $candidate = recruitmentApplication(candidate: ['preferred_locale' => 'de'])->candidate;
        $consent = talentPoolConsent($candidate, now()->addDays(30));
        $later = talentPoolConsent(recruitmentApplication()->candidate, now()->addDays(31));

        $this->artisan('talent:consent-reminders')->assertSuccessful();
        $this->artisan('talent:consent-reminders')->assertSuccessful();

        Mail::assertQueuedCount(1);
        Mail::assertQueued(ConsentReminderMail::class, fn (ConsentReminderMail $mail) => $mail->hasTo($candidate->email) && $mail->locale === 'de');
        expect($consent->refresh()->reminder_sent_at)->not->toBeNull()
            ->and($later->refresh()->reminder_sent_at)->toBeNull()
            ->and(EmailLog::sole()->template)->toBe('consent_reminder');
    });

    it('skips unconfirmed, anonymised, withdrawn and already renewed consents', function () {
        talentPoolConsent(recruitmentApplication(candidate: ['email_verified_at' => null])->candidate, now()->addDays(10));
        talentPoolConsent(recruitmentApplication(candidate: ['anonymised_at' => now()])->candidate, now()->addDays(10));
        talentPoolConsent(recruitmentApplication()->candidate, now()->addDays(10), ['withdrawn_at' => now()]);
        $renewed = recruitmentApplication()->candidate;
        talentPoolConsent($renewed, now()->addDays(10));
        talentPoolConsent($renewed, now()->addMonths(24), ['granted_at' => now()]);

        $this->artisan('talent:consent-reminders')->assertSuccessful();

        Mail::assertNothingQueued();
    });

    it('says when the consent ends and links to a page to keep the profile', function () {
        $candidate = recruitmentApplication(candidate: ['name' => 'Ada Lovelace'])->candidate;
        $consent = talentPoolConsent($candidate, now()->setDate(2027, 1, 10)->setTime(12, 0));

        $mail = (new ConsentReminderMail($consent))->locale('en');
        $html = $mail->render();

        expect($html)->toContain('Hello Ada')
            ->toContain('January 10, 2027')
            ->toContain('/talent/consent/'.$consent->id.'?expires=')
            ->toContain('Keep my profile');
    });
});

describe('keeping the profile', function () {
    beforeEach(fn () => $this->seed(ContentSeeder::class));

    it('only remembers the consent when the link is opened, and renews on the button', function () {
        $candidate = recruitmentApplication(candidate: ['preferred_locale' => 'de'])->candidate;
        $consent = talentPoolConsent($candidate, now()->addDays(20));
        $this->useLocale('de');

        $this->get(ConsentReminderMail::renewUrlFor($consent))
            ->assertRedirect('/de/'.trans('routes.consent_renew', [], 'de'));

        expect($candidate->consents()->count())->toBe(1);

        $this->get('/de/'.trans('routes.consent_renew', [], 'de'))
            ->assertOk()
            ->assertSee(__('talent.renew.ready.heading', [], 'de'))
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow');

        $this->post('/de/'.trans('routes.consent_renew', [], 'de'))
            ->assertRedirect('/de/'.trans('routes.consent_renew', [], 'de'));

        $new = $candidate->consents()->latest('id')->first();

        expect($candidate->consents()->count())->toBe(2)
            ->and($new->type)->toBe(ConsentType::TalentPool)
            ->and($new->locale)->toBe('de')
            ->and($new->wording_version)->toBe(config('talent.consent.version'))
            ->and($new->expires_at->isSameDay(now()->addMonthsNoOverflow(24)))->toBeTrue()
            ->and(Activity::query()->where('event', 'consent_renewed')->where('subject_id', $candidate->id)->count())->toBe(1);

        $this->get('/de/'.trans('routes.consent_renew', [], 'de'))
            ->assertSee(__('talent.renew.renewed.heading', [], 'de'));
    });

    it('does nothing for an altered or expired link, or a second click', function () {
        $candidate = recruitmentApplication()->candidate;
        $consent = talentPoolConsent($candidate, now()->addDays(20));
        $url = ConsentReminderMail::renewUrlFor($consent);
        $this->useLocale('en');

        $this->get(str_replace('/consent/'.$consent->id, '/consent/'.($consent->id + 1), $url));
        $this->post('/en/'.trans('routes.consent_renew', [], 'en'));
        expect($candidate->consents()->count())->toBe(1);

        $this->get('/en/'.trans('routes.consent_renew', [], 'en'))->assertSee(__('talent.renew.invalid.heading', [], 'en'));

        $this->travel(config('talent.recruitment.renew_link_days') + 1)->days();
        $this->get($url);
        $this->post('/en/'.trans('routes.consent_renew', [], 'en'));
        expect($candidate->consents()->count())->toBe(1);
    });

    it('cannot be renewed twice from the same email', function () {
        $candidate = recruitmentApplication()->candidate;
        $consent = talentPoolConsent($candidate, now()->addDays(20));
        $this->useLocale('en');

        $this->get(ConsentReminderMail::renewUrlFor($consent));
        $this->post('/en/'.trans('routes.consent_renew', [], 'en'));
        $this->get(ConsentReminderMail::renewUrlFor($consent));
        $this->post('/en/'.trans('routes.consent_renew', [], 'en'));

        expect($candidate->consents()->count())->toBe(2);
    });

    it('has the page in both languages', function (string $locale) {
        $this->useLocale($locale)->get("/{$locale}/".trans('routes.consent_renew', [], $locale))
            ->assertOk()
            ->assertSee(__('talent.renew.invalid.heading', [], $locale));
    })->with('locales');
});

describe('anonymising', function () {
    function expiredCandidate(ApplicationStatus $status = ApplicationStatus::TalentPool): Candidate
    {
        Storage::fake('cvs');
        Storage::disk('cvs')->put('old.pdf', 'cv');

        $candidate = recruitmentApplication($status, [
            'name' => 'Ada Lovelace', 'statement' => 'Hi', 'linkedin_url' => 'https://www.linkedin.com/in/ada',
        ])->candidate;
        $candidate->forceFill(['cv_path' => 'old.pdf', 'cv_original_name' => 'ada.pdf', 'cv_text' => 'Power BI'])->saveQuietly();
        $candidate->skills()->attach(Skill::factory()->create());
        $candidate->tags()->attach(Tag::named('Relocation'));
        $candidate->notes()->create(['body' => 'Note']);
        $candidate->emailLogs()->create(['template' => 'shortlisted', 'mailable' => 'RecruitmentMail', 'recipient' => $candidate->email, 'locale' => 'en', 'subject' => 'Hi Ada', 'status' => 'sent']);
        talentPoolConsent($candidate, now()->subDay());

        return $candidate;
    }

    it('removes the personal data of candidates whose consent has ended', function () {
        $candidate = expiredCandidate();
        $kept = recruitmentApplication(candidate: ['name' => 'Still Here'])->candidate;
        talentPoolConsent($kept, now()->addMonth());

        $this->artisan('talent:anonymise-expired')->assertSuccessful();

        $candidate->refresh();

        expect($candidate->name)->toBe(Anonymiser::NAME)
            ->and($candidate->email)->toBe("anonymised-{$candidate->id}@anonymised.invalid")
            ->and($candidate->phone)->toBe('')
            ->and($candidate->statement)->toBeNull()
            ->and($candidate->linkedin_url)->toBeNull()
            ->and($candidate->cv_path)->toBeNull()
            ->and($candidate->cv_text)->toBeNull()
            ->and($candidate->status)->toBe(CandidateStatus::Anonymised)
            ->and($candidate->anonymised_at)->not->toBeNull()
            ->and($candidate->skills()->count())->toBe(0)
            ->and($candidate->tags()->count())->toBe(0)
            ->and(CandidateNote::count())->toBe(0)
            ->and($candidate->emailLogs()->sole()->recipient)->toBe('anonymised')
            ->and($candidate->applications()->count())->toBe(1)
            ->and($candidate->consents()->count())->toBe(1)
            ->and($kept->refresh()->name)->toBe('Still Here')
            ->and(Activity::query()->where('event', 'anonymised')->where('subject_id', $candidate->id)->sole()->properties['reason'])->toBe('consent_expired');

        Storage::disk('cvs')->assertMissing('old.pdf');
    });

    it('waits while a selection is in progress', function (ApplicationStatus $status) {
        $candidate = expiredCandidate($status);

        $this->artisan('talent:anonymise-expired')->assertSuccessful();

        expect($candidate->refresh()->isAnonymised())->toBeFalse();
    })->with([ApplicationStatus::UnderReview, ApplicationStatus::Shortlisted, ApplicationStatus::Assessment, ApplicationStatus::Interview]);

    it('counts without changing anything on a dry run', function () {
        $candidate = expiredCandidate();

        $this->artisan('talent:anonymise-expired', ['--dry-run' => true])
            ->expectsOutputToContain('1 candidate would be anonymised')
            ->assertSuccessful();

        expect($candidate->refresh()->isAnonymised())->toBeFalse();
    });

    it('treats a withdrawn consent as ended', function () {
        $candidate = recruitmentApplication()->candidate;
        talentPoolConsent($candidate, now()->addYear(), ['withdrawn_at' => now()]);

        expect(Anonymiser::expired()->pluck('id')->all())->toBe([$candidate->id]);
    });

    it('closes anonymised profiles for the board and the mails', function () {
        $application = expiredCandidate()->applications()->sole();
        $this->artisan('talent:anonymise-expired');
        $this->actingAs(staffUser(AdminRole::Recruiter));

        expect(fn () => app(Pipeline::class)->move($application->refresh(), ApplicationStatus::Selected))
            ->toThrow(RecruitmentRefused::class);
    });
});

it('runs the reminder and the anonymisation every day', function () {
    $commands = collect(app(Schedule::class)->events())->map(fn ($event) => $event->command);

    expect($commands->filter(fn (?string $command) => str_contains((string) $command, 'talent:consent-reminders')))->toHaveCount(1)
        ->and($commands->filter(fn (?string $command) => str_contains((string) $command, 'talent:anonymise-expired')))->toHaveCount(1);
});
