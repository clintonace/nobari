<?php

use App\Filament\Resources\Candidates\CandidateResource;
use App\Filament\Resources\Candidates\Pages\ListCandidates;
use App\Filament\Resources\Candidates\Pages\ViewCandidate;
use App\Filament\Resources\Candidates\RelationManagers\ActivitiesRelationManager;
use App\Filament\Resources\Candidates\RelationManagers\ApplicationsRelationManager;
use App\Models\Application;
use App\Models\Candidate;
use App\Models\JobRole;
use App\Models\Skill;
use App\Support\AdminRole;
use App\Support\Talent\ApplicationStatus;
use App\Support\Talent\CandidateStatus;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;

function applyFor(Candidate $candidate, JobRole $role, ApplicationStatus $status = ApplicationStatus::Received): Application
{
    return $candidate->applications()->create([
        'job_role_id' => $role->id,
        'role_title' => $role->translated('title', 'en'),
        'status' => $status,
        'applied_at' => now(),
    ]);
}

describe('access', function () {
    it('lets recruiters and super admins see candidates', function (AdminRole $role) {
        $candidate = Candidate::factory()->create();
        $this->actingAs(staffUser($role));

        $this->get(CandidateResource::getUrl('index'))->assertOk()->assertSee($candidate->name);
        $this->get(CandidateResource::getUrl('view', ['record' => $candidate]))->assertOk()->assertSee($candidate->email);
    })->with([AdminRole::Recruiter, AdminRole::SuperAdmin]);

    it('keeps content editors away from candidates', function () {
        $candidate = Candidate::factory()->create();
        $this->actingAs(staffUser(AdminRole::ContentEditor));

        $this->get(CandidateResource::getUrl('index'))->assertForbidden();
        $this->get(CandidateResource::getUrl('view', ['record' => $candidate]))->assertForbidden();
        $this->get('/admin')->assertOk()->assertDontSee(CandidateResource::getUrl('index'));
    });

    it('sends guests to the login page', function () {
        $this->get(CandidateResource::getUrl('index'))->assertRedirect('/admin/login');
    });

    it('has no create or edit pages', function () {
        expect(CandidateResource::hasPage('create'))->toBeFalse()
            ->and(CandidateResource::hasPage('edit'))->toBeFalse();
    });
});

describe('the list', function () {
    beforeEach(fn () => $this->actingAs(staffUser(AdminRole::Recruiter)));

    // The search itself (MySQL full-text, Phase 8) is tested in tests/Search/CandidateSearchTest.php:
    // full-text indexes only see committed rows, and these tests run inside a transaction.

    it('filters by role, including no role', function () {
        $role = JobRole::factory()->create();
        $applied = Candidate::factory()->create();
        applyFor($applied, $role);
        $talentPool = Candidate::factory()->create();

        Livewire::test(ListCandidates::class)
            ->filterTable('role', (string) $role->id)
            ->assertCanSeeTableRecords([$applied])
            ->assertCanNotSeeTableRecords([$talentPool])
            ->filterTable('role', 'none')
            ->assertCanSeeTableRecords([$talentPool])
            ->assertCanNotSeeTableRecords([$applied]);
    });

    it('filters by skills, keeping candidates who have all of them', function () {
        [$sql, $python] = Skill::factory()->count(2)->create();
        $both = Candidate::factory()->create();
        $both->skills()->attach([$sql->id, $python->id]);
        $one = Candidate::factory()->create();
        $one->skills()->attach($sql->id);

        Livewire::test(ListCandidates::class)
            ->filterTable('skills', [$sql->id, $python->id])
            ->assertCanSeeTableRecords([$both])
            ->assertCanNotSeeTableRecords([$one]);
    });

    it('filters by experience', function () {
        $senior = Candidate::factory()->create(['experience_level' => 'senior']);
        $junior = Candidate::factory()->create(['experience_level' => 'junior']);

        Livewire::test(ListCandidates::class)
            ->filterTable('experience_level', ['senior'])
            ->assertCanSeeTableRecords([$senior])
            ->assertCanNotSeeTableRecords([$junior]);
    });

    it('filters by application status and by email confirmation', function () {
        $role = JobRole::factory()->create();
        $shortlisted = Candidate::factory()->verified()->create();
        applyFor($shortlisted, $role, ApplicationStatus::Shortlisted);
        $pending = Candidate::factory()->create();

        Livewire::test(ListCandidates::class)
            ->filterTable('application_status', [ApplicationStatus::Shortlisted->value])
            ->assertCanSeeTableRecords([$shortlisted])
            ->assertCanNotSeeTableRecords([$pending])
            ->resetTableFilters()
            ->filterTable('status', CandidateStatus::Pending->value)
            ->assertCanSeeTableRecords([$pending])
            ->assertCanNotSeeTableRecords([$shortlisted]);
    });

    it('counts confirmed applications waiting for review in the menu', function () {
        $role = JobRole::factory()->create();
        applyFor(Candidate::factory()->create(), $role);
        applyFor(Candidate::factory()->create(), $role, ApplicationStatus::Shortlisted);

        expect(CandidateResource::getNavigationBadge())->toBe('1');
    });
});

describe('a candidate', function () {
    it('records who opened the profile', function () {
        $user = staffUser(AdminRole::Recruiter);
        $candidate = Candidate::factory()->create();

        $this->actingAs($user)->get(CandidateResource::getUrl('view', ['record' => $candidate]))->assertOk();

        $activity = Activity::where('event', 'viewed')->sole();

        expect($activity->log_name)->toBe('recruitment')
            ->and($activity->subject->is($candidate))->toBeTrue()
            ->and($activity->causer->is($user))->toBeTrue();
    });

    it('shows changes waiting for the candidate\'s confirmation', function () {
        $this->actingAs(staffUser(AdminRole::Recruiter));
        $candidate = Candidate::factory()->verified()->create(['pending_update' => ['submitted_at' => now()->toIso8601String()]]);

        Livewire::test(ViewCandidate::class, ['record' => $candidate->id])
            ->assertSee(__('admin.candidates.pending_update.heading'));
    });

    it('lets a recruiter set the application status, and logs it', function () {
        $user = staffUser(AdminRole::Recruiter);
        $this->actingAs($user);
        $candidate = Candidate::factory()->verified()->create();
        $application = applyFor($candidate, JobRole::factory()->create());

        Livewire::test(ApplicationsRelationManager::class, ['ownerRecord' => $candidate, 'pageClass' => ViewCandidate::class])
            ->assertCanSeeTableRecords([$application])
            ->call('updateTableColumnState', 'status', (string) $application->getKey(), ApplicationStatus::Shortlisted->value);

        expect($application->refresh()->status)->toBe(ApplicationStatus::Shortlisted);

        Livewire::test(ActivitiesRelationManager::class, ['ownerRecord' => $candidate, 'pageClass' => ViewCandidate::class])
            ->assertSee(ApplicationStatus::Shortlisted->label())
            ->assertSee($user->name);
    });

    // Phase 8: the delete asks for the email address (more in CandidateEraseTest).
    it('can only be deleted by a super admin, CV included', function () {
        Storage::fake('cvs');
        Storage::disk('cvs')->put('cv.pdf', 'x');
        $candidate = Candidate::factory()->withCv('cv.pdf')->create();

        $this->actingAs(staffUser(AdminRole::Recruiter));
        Livewire::test(ViewCandidate::class, ['record' => $candidate->id])->assertActionHidden('erase');

        $this->actingAs(staffUser(AdminRole::SuperAdmin));
        Livewire::test(ViewCandidate::class, ['record' => $candidate->id])
            ->callAction('erase', ['confirm' => $candidate->email])
            ->assertHasNoActionErrors();

        expect(Candidate::count())->toBe(0);
        Storage::disk('cvs')->assertMissing('cv.pdf');
    });
});
