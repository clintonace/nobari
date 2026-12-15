<?php

use App\Mail\JobAlertMail;
use App\Models\Candidate;
use App\Models\JobRole;
use App\Models\Skill;
use App\Support\Careers\JobStatus;
use App\Support\Careers\Workstream;
use App\Support\Talent\ApplicationStatus;
use App\Support\Talent\Discipline;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Mail;
use Spatie\Activitylog\Models\Activity;

/*
| Job alerts (Phase 11): opt in on the dashboard; `talent:job-alerts` emails
| new roles that match the candidate's main field or skills; the link in the
| email switches them off without logging in.
*/

beforeEach(function () {
    $this->useLocale('en');
    Mail::fake();
});

/** A candidate with job alerts on, in Data Analysis, with the given skills. */
function alertCandidate(array $skills = [], array $attributes = []): Candidate
{
    $candidate = accountCandidate($attributes + [
        'discipline' => Discipline::DataAnalysis,
        'job_alerts' => true,
        'job_alerts_at' => now(),
    ]);

    foreach ($skills as $name) {
        $candidate->skills()->attach(Skill::query()->firstOrCreate(['name' => $name], ['slug' => Skill::slugFor($name), 'is_approved' => true]));
    }

    return $candidate;
}

/** A new published role (alerts not sent yet). */
function alertRole(Workstream $workstream, array $attributes = []): JobRole
{
    return JobRole::factory()->create($attributes + [
        'workstream' => $workstream,
        'required_skills' => ['en' => ['Terraform']],
        'preferred_skills' => ['en' => []],
        'alerts_sent_at' => null,
    ]);
}

describe('the dashboard switch', function () {
    it('is off by default and can be switched on and off', function () {
        $candidate = accountCandidate();
        expect($candidate->refresh()->job_alerts)->toBeFalse();

        $this->actingAs($candidate, 'candidate')
            ->get(accountUrl('account_alerts'))
            ->assertOk()
            ->assertSee(__('account.alerts.title'));

        $this->put(accountUrl('account_alerts'), ['job_alerts' => '1'])
            ->assertRedirect(accountUrl('account_alerts'))
            ->assertSessionHas('status', __('account.alerts.saved_on'));

        expect($candidate->refresh()->job_alerts)->toBeTrue()
            ->and($candidate->job_alerts_at)->not->toBeNull();

        $this->put(accountUrl('account_alerts'), ['job_alerts' => '0'])
            ->assertSessionHas('status', __('account.alerts.saved_off'));

        expect($candidate->refresh()->job_alerts)->toBeFalse()
            ->and($candidate->job_alerts_at)->toBeNull()
            ->and(Activity::query()->where('subject_id', $candidate->id)->whereIn('event', ['job_alerts_on', 'job_alerts_off'])->count())->toBe(2);
    });

    it('needs a yes or no', function () {
        $this->actingAs(accountCandidate(), 'candidate')
            ->put(accountUrl('account_alerts'), ['job_alerts' => 'maybe'])
            ->assertSessionHasErrors('job_alerts');
    });

    it('is for logged-in candidates only', function () {
        $this->get(accountUrl('account_alerts'))->assertRedirect(accountUrl('account_login'));
        $this->put(accountUrl('account_alerts'), ['job_alerts' => '1'])->assertRedirect(accountUrl('account_login'));
    });
});

describe('the talent:job-alerts command', function () {
    it('emails a match on the main field and a match on skills', function () {
        $byField = alertCandidate();
        $bySkill = alertCandidate(['terraform'], ['discipline' => Discipline::ArtificialIntelligence]);
        $neither = alertCandidate(['Excel'], ['discipline' => Discipline::Other]);

        $role = alertRole(Workstream::DataAnalysis, ['required_skills' => ['en' => ['SQL'], 'de' => ['Terraform']]]);

        $this->artisan('talent:job-alerts')->assertSuccessful();

        Mail::assertQueued(JobAlertMail::class, fn (JobAlertMail $mail) => $mail->hasTo($byField->email) && $mail->roleIds === [$role->id]);
        Mail::assertQueued(JobAlertMail::class, fn (JobAlertMail $mail) => $mail->hasTo($bySkill->email));
        Mail::assertNotQueued(JobAlertMail::class, fn (JobAlertMail $mail) => $mail->hasTo($neither->email));
        Mail::assertQueuedCount(2);

        expect($role->refresh()->alerts_sent_at)->not->toBeNull();
    });

    it('sends one email listing every matching role', function () {
        $candidate = alertCandidate();
        $first = alertRole(Workstream::DataAnalysis, ['title' => ['en' => 'Data Analyst']]);
        $second = alertRole(Workstream::DataAnalysis, ['title' => ['en' => 'BI Developer']]);
        alertRole(Workstream::DigitalSolutions);

        $this->artisan('talent:job-alerts')->assertSuccessful();

        Mail::assertQueuedCount(1);
        Mail::assertQueued(JobAlertMail::class, function (JobAlertMail $mail) use ($candidate, $first, $second) {
            $html = $mail->render();

            return $mail->hasTo($candidate->email)
                && collect($mail->roleIds)->sort()->values()->all() === collect([$first->id, $second->id])->sort()->values()->all()
                && str_contains($html, 'Data Analyst')
                && str_contains($html, 'BI Developer')
                && str_contains($html, e(JobAlertMail::unsubscribeUrlFor($candidate)));
        });
    });

    it('leaves out candidates who opted out, are unverified or anonymised', function () {
        alertCandidate([], ['job_alerts' => false]);
        alertCandidate([], ['email_verified_at' => null]);
        alertCandidate([], ['anonymised_at' => now()]);
        alertRole(Workstream::DataAnalysis);

        $this->artisan('talent:job-alerts')->assertSuccessful();

        Mail::assertNothingQueued();
    });

    it('leaves out roles the candidate already applied for', function () {
        $candidate = alertCandidate();
        $role = alertRole(Workstream::DataAnalysis);
        $candidate->applications()->create(['job_role_id' => $role->id, 'role_title' => 'x', 'status' => ApplicationStatus::Received, 'applied_at' => now()]);

        $this->artisan('talent:job-alerts')->assertSuccessful();

        Mail::assertNothingQueued();
    });

    it('announces each role once, and never drafts or roles published before alerts existed', function () {
        alertCandidate();
        alertRole(Workstream::DataAnalysis, ['alerts_sent_at' => now()->subWeek()]);
        alertRole(Workstream::DataAnalysis, ['status' => JobStatus::Draft, 'published_at' => null]);
        alertRole(Workstream::DataAnalysis);

        $this->artisan('talent:job-alerts')->assertSuccessful();
        $this->artisan('talent:job-alerts')->assertSuccessful();

        Mail::assertQueuedCount(1);
    });

    it('writes in the candidate\'s language', function () {
        $candidate = alertCandidate([], ['preferred_locale' => 'de']);
        alertRole(Workstream::DataAnalysis);

        $this->artisan('talent:job-alerts');

        Mail::assertQueued(JobAlertMail::class, fn (JobAlertMail $mail) => $mail->hasTo($candidate->email) && $mail->locale === 'de');
    });

    it('carries a List-Unsubscribe header', function () {
        $candidate = alertCandidate();

        $headers = (new JobAlertMail($candidate, []))->headers()->text;

        expect($headers['List-Unsubscribe'])->toBe('<'.JobAlertMail::unsubscribeUrlFor($candidate).'>');
    });

    it('runs every hour', function () {
        $commands = collect(app(Schedule::class)->events())->map(fn ($event) => (string) $event->command);

        expect($commands->filter(fn (string $command) => str_contains($command, 'talent:job-alerts')))->toHaveCount(1);
    });
});

describe('stopping job alerts from the email', function () {
    it('opens the page in the candidate\'s language without changing anything', function () {
        $candidate = alertCandidate([], ['preferred_locale' => 'de']);

        $this->get(JobAlertMail::unsubscribeUrlFor($candidate))
            ->assertRedirect(url('de/'.trans('routes.job_alerts_off', [], 'de')))
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow');

        expect($candidate->refresh()->job_alerts)->toBeTrue();
    });

    it('switches job alerts off with the button', function () {
        $candidate = alertCandidate();
        $page = url('en/'.trans('routes.job_alerts_off', [], 'en'));

        $this->get(JobAlertMail::unsubscribeUrlFor($candidate));
        $this->get($page)->assertOk()->assertSee(__('account.alerts_off.ready'))->assertHeader('X-Robots-Tag', 'noindex, nofollow');

        $this->post($page)->assertRedirect($page);

        expect($candidate->refresh()->job_alerts)->toBeFalse();
        $this->get($page)->assertSee(__('account.alerts_off.stopped'));
    });

    it('says when they are already off', function () {
        $candidate = alertCandidate([], ['job_alerts' => false]);
        $page = url('en/'.trans('routes.job_alerts_off', [], 'en'));

        $this->get(JobAlertMail::unsubscribeUrlFor($candidate));
        $this->get($page)->assertSee(__('account.alerts_off.already'));
    });

    it('refuses a changed or unsigned link', function () {
        $candidate = alertCandidate();
        $other = alertCandidate();
        $page = url('en/'.trans('routes.job_alerts_off', [], 'en'));

        $forged = str_replace("/job-alerts/{$candidate->id}?", "/job-alerts/{$other->id}?", JobAlertMail::unsubscribeUrlFor($candidate));
        $this->get($forged);
        $this->get($page)->assertSee(__('account.alerts_off.invalid'));
        $this->post($page);

        $this->get(route('talent.job-alerts', ['candidate' => $other->id]));
        $this->post($page);

        expect($other->refresh()->job_alerts)->toBeTrue()
            ->and($candidate->refresh()->job_alerts)->toBeTrue();
    });
});
