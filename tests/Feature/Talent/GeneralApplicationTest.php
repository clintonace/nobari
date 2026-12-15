<?php

use App\Filament\Resources\Candidates\Pages\ListCandidates;
use App\Jobs\IndexCvTextJob;
use App\Models\Application;
use App\Models\Candidate;
use App\Models\JobRole;
use App\Services\TalentRegistrar;
use App\Support\AdminRole;
use App\Support\Talent\ApplicationStatus;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function () {
    Mail::fake();
    Storage::fake('cvs');
});

it('gives a candidate without a role a general Talent Network application', function () {
    filledTalentForm()->call('submit')->assertHasNoErrors();

    $application = Application::sole();

    expect($application->is_general)->toBeTrue()
        ->and($application->job_role_id)->toBeNull()
        ->and($application->status)->toBe(ApplicationStatus::New)
        ->and($application->status_changed_at)->not->toBeNull();

    app(TalentRegistrar::class)->confirm(Candidate::sole());

    expect($application->refresh()->status)->toBe(ApplicationStatus::Received);
});

it('gives no general application to someone who applies for a role', function () {
    $role = JobRole::factory()->create();

    filledTalentForm(['consentApplication' => true], ['role' => $role->slug])->call('submit')->assertHasNoErrors();

    expect(Application::sole()->is_general)->toBeFalse();
});

it('keeps one general application when a candidate sends the form again', function () {
    $candidate = recruitmentApplication()->candidate;

    Application::generalFor($candidate);
    Application::generalFor($candidate);

    expect($candidate->applications()->count())->toBe(1);
});

it('names "the NOBARI Talent Network" in emails for a general application', function () {
    $candidate = recruitmentApplication()->candidate;

    expect($candidate->roleTitleFor('en'))->toBe(__('email_templates.no_role', [], 'en'))
        ->and($candidate->roleTitleFor('de'))->toBe(__('email_templates.no_role', [], 'de'));
});

it('still finds Talent Network candidates with the "no role" filter', function () {
    $general = recruitmentApplication()->candidate;
    $withRole = recruitmentApplication(role: JobRole::factory()->create())->candidate;
    $this->actingAs(staffUser(AdminRole::Recruiter));

    Livewire::test(ListCandidates::class)
        ->filterTable('role', 'none')
        ->assertCanSeeTableRecords([$general])
        ->assertCanNotSeeTableRecords([$withRole]);
});

it('reads a new CV for the search after the candidate is saved', function () {
    Bus::fake([IndexCvTextJob::class]);

    filledTalentForm()->call('submit')->assertHasNoErrors();

    Bus::assertDispatched(IndexCvTextJob::class, fn (IndexCvTextJob $job) => $job->candidateId === Candidate::sole()->id);
});
