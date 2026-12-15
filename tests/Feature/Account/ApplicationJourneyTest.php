<?php

use App\Models\Application;
use App\Models\ApplicationStatusChange;
use App\Models\Candidate;
use App\Models\JobRole;
use App\Services\Recruitment\Pipeline;
use App\Support\Account\ApplicationJourney;
use App\Support\Account\ApplicationProgress;
use App\Support\Talent\ApplicationStatus;
use Spatie\Activitylog\Models\Activity;

/*
| How an application moved (Phase 11 addition): every status is kept in
| application_status_changes and shown to the candidate on "My applications"
| as a bar and a dated history, also after the application has ended.
*/

beforeEach(fn () => $this->useLocale('en'));

/** A role application of a signed-up candidate, moved through $statuses one minute apart. */
function movedApplication(array $statuses, ?Candidate $candidate = null): Application
{
    $candidate ??= accountCandidate();
    $application = $candidate->applications()->create([
        'job_role_id' => JobRole::factory()->create(['title' => ['en' => 'Data Analyst', 'de' => 'Datenanalyst']])->id,
        'role_title' => 'Data Analyst',
        'status' => ApplicationStatus::Received,
        'applied_at' => now(),
    ]);

    foreach ($statuses as $status) {
        test()->travel(1)->minutes();
        app(Pipeline::class)->move($application, $status);
    }

    return $application->fresh();
}

it('keeps every status an application moves to, with the time', function () {
    $application = movedApplication([ApplicationStatus::UnderReview, ApplicationStatus::Shortlisted, ApplicationStatus::NotSelected]);

    expect($application->statusChanges->pluck('status')->all())->toBe([
        ApplicationStatus::Received, ApplicationStatus::UnderReview, ApplicationStatus::Shortlisted, ApplicationStatus::NotSelected,
    ])
        ->and($application->statusChanges->last()->changed_at->equalTo($application->status_changed_at))->toBeTrue();
});

it('writes nothing when something else changes or the status stays the same', function () {
    $application = movedApplication([ApplicationStatus::UnderReview]);

    $application->update(['reviewer_id' => null, 'role_title' => 'Senior Data Analyst']);
    app(Pipeline::class)->move($application, ApplicationStatus::UnderReview);
    $application->update(['role_title' => 'Data Analyst']);

    expect($application->statusChanges()->count())->toBe(2);
});

it('builds the bar and the history in friendly stages', function () {
    $candidate = accountCandidate();
    $application = $candidate->applications()->create(['is_general' => true, 'role_title' => Application::GENERAL_TITLE, 'status' => ApplicationStatus::New, 'applied_at' => now()]);

    foreach ([ApplicationStatus::Received, ApplicationStatus::UnderReview, ApplicationStatus::Shortlisted, ApplicationStatus::Interview, ApplicationStatus::NotSelected] as $status) {
        $this->travel(1)->minutes();
        $application->update(['status' => $status]);
    }

    $journey = ApplicationJourney::of($application->fresh());

    // New and Received are both "Received" for the candidate: one move.
    expect(array_map(fn (array $move) => $move['progress'], $journey->moves()))->toBe([
        ApplicationProgress::Received, ApplicationProgress::InReview, ApplicationProgress::Shortlisted, ApplicationProgress::Interview, ApplicationProgress::Closed,
    ])
        ->and(array_map(fn (array $stage) => $stage['state'], $journey->stages()))->toBe(['done', 'done', 'done', 'skipped', 'done'])
        ->and($journey->hasEnded())->toBeTrue()
        ->and($journey->outcome())->toBe(ApplicationProgress::Closed);
});

it('marks where an open application is now and what is still to come', function () {
    $journey = ApplicationJourney::of(movedApplication([ApplicationStatus::UnderReview]));

    expect(array_map(fn (array $stage) => $stage['state'], $journey->stages()))->toBe(['done', 'current', 'open', 'open', 'open'])
        ->and($journey->outcome())->toBeNull();
});

it('shows a candidate who was not selected how far they got, with dates', function (string $locale) {
    $application = movedApplication([ApplicationStatus::UnderReview, ApplicationStatus::Shortlisted, ApplicationStatus::Assessment, ApplicationStatus::NotSelected]);

    $html = $this->useLocale($locale)->actingAs($application->candidate, 'candidate')
        ->get(accountUrl('account_applications', $locale))
        ->assertOk()
        ->assertSee(__('account.applications.history', [], $locale))
        ->assertDontSee(ApplicationStatus::NotSelected->label())
        ->getContent();

    $track = str($html)->after('class="journey-track')->before('</ol>')->toString();
    $history = str($html)->after('class="journey-history')->before('</ol>')->toString();

    expect(substr_count($track, 'data-state="done"'))->toBe(4)
        ->and(substr_count($track, 'data-state="skipped"'))->toBe(1)
        ->and($track)->toContain('data-outcome="muted" aria-current="step"')
        ->and($track)->toContain(__('account.progress.closed.label', [], $locale))
        ->and(substr_count($history, 'class="journey-move"'))->toBe(5)
        ->and($history)->toContain(__('account.progress.assessment.label', [], $locale))
        ->and($history)->toContain('datetime="'.$application->status_changed_at->toIso8601String().'"')
        ->and($history)->toContain(now()->timezone(config('careers.timezone'))->locale($locale)->isoFormat('LL'));
})->with('locales');

it('keeps the history closed until the candidate opens it, with the number of steps', function () {
    $application = movedApplication([ApplicationStatus::UnderReview, ApplicationStatus::Shortlisted]);

    $html = $this->actingAs($application->candidate, 'candidate')->get(accountUrl('account_applications'))->assertOk()->getContent();

    expect($html)->toContain('<details class="journey-details')
        ->and(str($html)->match('/<details class="journey-details[^>]*>/')->toString())->not->toContain(' open')
        ->and(str($html)->after('<summary class="journey-summary">')->before('</summary>')->toString())
        ->toContain(__('account.applications.history'))
        ->toContain('3 steps');
});

it('keeps the history when the activity log is cleaned', function () {
    $application = movedApplication([ApplicationStatus::UnderReview, ApplicationStatus::Interview, ApplicationStatus::TalentPool]);
    Activity::query()->delete();

    $this->actingAs($application->candidate, 'candidate')
        ->get(accountUrl('account_applications'))
        ->assertOk()
        ->assertSeeInOrder([
            __('account.applications.history'),
            __('account.progress.received.label'),
            __('account.progress.in_review.label'),
            __('account.progress.interview.label'),
            __('account.progress.talent_pool.label'),
        ]);

    expect($application->statusChanges()->count())->toBe(4);
});

it('shows each candidate only their own history', function () {
    $mine = movedApplication([ApplicationStatus::UnderReview]);
    movedApplication([ApplicationStatus::Shortlisted, ApplicationStatus::Assessment]);

    $html = $this->actingAs($mine->candidate, 'candidate')->get(accountUrl('account_applications'))->assertOk()->getContent();

    expect(substr_count($html, 'class="journey-move'))->toBe(2)
        ->and(str($html)->after('class="journey-history')->toString())->not->toContain(__('account.progress.assessment.label'));
});

it('removes the history with the application', function () {
    $application = movedApplication([ApplicationStatus::UnderReview]);

    $application->delete();

    expect(ApplicationStatusChange::query()->where('application_id', $application->id)->count())->toBe(0);
});

it('fills the history of earlier applications from the activity log', function () {
    $application = movedApplication([ApplicationStatus::UnderReview, ApplicationStatus::Shortlisted, ApplicationStatus::UnderReview]);
    $untracked = activity()->withoutLogs(fn () => movedApplication([ApplicationStatus::Interview]));
    $migration = require database_path('migrations/2026_12_14_150000_create_application_status_changes_table.php');

    $migration->down();
    $migration->up();

    expect(ApplicationStatusChange::query()->where('application_id', $application->id)->orderBy('id')->pluck('status')->map->value->all())
        ->toBe(['received', 'under_review', 'shortlisted', 'under_review'])
        // No activity log: the status it is in now.
        ->and(ApplicationStatusChange::query()->where('application_id', $untracked->id)->pluck('status')->map->value->all())
        ->toBe(['interview']);
});
