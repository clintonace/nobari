<?php

use App\Filament\Resources\Candidates\Pages\ListCandidates;
use App\Filament\Resources\Candidates\Pages\ViewCandidate;
use App\Filament\Resources\Candidates\RelationManagers\ApplicationsRelationManager;
use App\Filament\Resources\Candidates\RelationManagers\NotesRelationManager;
use App\Mail\RecruitmentMail;
use App\Models\Candidate;
use App\Models\CandidateNote;
use App\Models\JobRole;
use App\Models\Tag;
use App\Support\AdminRole;
use App\Support\Email\EmailTemplateKey;
use App\Support\Talent\ApplicationStatus;
use Database\Seeders\EmailTemplateSeeder;
use Filament\Actions\DeleteAction;
use Filament\Actions\Testing\TestAction;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;

beforeEach(function () {
    Mail::fake();
    $this->seed(EmailTemplateSeeder::class);
});

describe('internal notes', function () {
    it('adds a note with its author and time', function () {
        $candidate = recruitmentApplication()->candidate;
        $this->actingAs($recruiter = staffUser(AdminRole::Recruiter));
        $this->freezeTime();

        Livewire::test(NotesRelationManager::class, ['ownerRecord' => $candidate, 'pageClass' => ViewCandidate::class])
            ->callAction(TestAction::make('create')->table(), ['body' => "Strong Power BI.\nCall back in March."])
            ->assertHasNoActionErrors()
            ->assertSee('Call back in March.')
            ->assertSee($recruiter->name);

        expect(CandidateNote::sole())
            ->candidate_id->toBe($candidate->id)
            ->user_id->toBe($recruiter->id)
            ->created_at->toDateTimeString()->toBe(now()->toDateTimeString());
    });

    it('needs some text', function () {
        $candidate = recruitmentApplication()->candidate;
        $this->actingAs(staffUser(AdminRole::Recruiter));

        Livewire::test(NotesRelationManager::class, ['ownerRecord' => $candidate, 'pageClass' => ViewCandidate::class])
            ->callAction(TestAction::make('create')->table(), ['body' => ''])
            ->assertHasActionErrors(['body' => 'required']);

        expect(CandidateNote::count())->toBe(0);
    });

    it('shows a note as plain text', function () {
        $candidate = recruitmentApplication()->candidate;
        $this->actingAs($recruiter = staffUser(AdminRole::Recruiter));
        $candidate->notes()->create(['user_id' => $recruiter->id, 'body' => '<b>bold</b>']);

        Livewire::test(NotesRelationManager::class, ['ownerRecord' => $candidate, 'pageClass' => ViewCandidate::class])
            ->assertSeeHtml('&lt;b&gt;bold&lt;/b&gt;')
            ->assertDontSeeHtml('<b>bold</b>');
    });

    it('lets only the author or a super admin delete a note', function () {
        $candidate = recruitmentApplication()->candidate;
        $author = staffUser(AdminRole::Recruiter);
        $note = $candidate->notes()->create(['user_id' => $author->id, 'body' => 'Mine']);

        $this->actingAs(staffUser(AdminRole::Recruiter));
        Livewire::test(NotesRelationManager::class, ['ownerRecord' => $candidate, 'pageClass' => ViewCandidate::class])
            ->assertTableActionHidden(DeleteAction::class, $note);

        $this->actingAs($author);
        Livewire::test(NotesRelationManager::class, ['ownerRecord' => $candidate, 'pageClass' => ViewCandidate::class])
            ->callTableAction(DeleteAction::class, $note);

        expect(CandidateNote::count())->toBe(0);
    });

    it('keeps notes from content editors', function () {
        $candidate = recruitmentApplication()->candidate;
        $this->actingAs(staffUser(AdminRole::ContentEditor));

        expect(NotesRelationManager::canViewForRecord($candidate, ViewCandidate::class))->toBeFalse();
    });
});

describe('tags', function () {
    it('edits the tags on the candidate page', function () {
        $candidate = recruitmentApplication()->candidate;
        $candidate->tags()->attach(Tag::named('Old'));
        $this->actingAs(staffUser(AdminRole::Recruiter));

        Livewire::test(ViewCandidate::class, ['record' => $candidate->id])
            ->assertSee('Old')
            ->callAction(TestAction::make('editTags')->schemaComponent('tags', schema: 'infolist'), ['tags' => ['Relocation', 'German C1']])
            ->assertHasNoActionErrors();

        expect($candidate->tags()->pluck('name')->all())->toEqualCanonicalizing(['German C1', 'Relocation']);
    });

    it('treats different spellings as one tag and keeps names tidy', function () {
        $a = Tag::named('  german   B2 ');
        $b = Tag::named('German b2');

        expect($a->id)->toBe($b->id)
            ->and($a->name)->toBe('german B2')
            ->and(Tag::idsFor(['<i>x</i>', '!!!', str_repeat('a', 80)]))->toHaveCount(2)
            ->and(Tag::query()->where('name', 'x')->exists())->toBeTrue();
    });

    it('filters and tags candidates from the candidates list', function () {
        $tagged = recruitmentApplication()->candidate;
        $other = recruitmentApplication()->candidate;
        $this->actingAs(staffUser(AdminRole::Recruiter));

        Livewire::test(ListCandidates::class)
            ->callTableBulkAction('addTag', [$tagged], ['tags' => ['Shortlist 2027']])
            ->filterTable('tags', [Tag::named('Shortlist 2027')->id])
            ->assertCanSeeTableRecords([$tagged])
            ->assertCanNotSeeTableRecords([$other]);
    });
});

describe('the applications tab', function () {
    it('changes status and reviewer through the pipeline rules, logged', function () {
        $application = recruitmentApplication(role: JobRole::factory()->create());
        $this->actingAs($recruiter = staffUser(AdminRole::Recruiter));

        Livewire::test(ApplicationsRelationManager::class, ['ownerRecord' => $application->candidate, 'pageClass' => ViewCandidate::class])
            ->call('updateTableColumnState', 'status', (string) $application->id, ApplicationStatus::Shortlisted->value)
            ->call('updateTableColumnState', 'reviewer_id', (string) $application->id, (string) $recruiter->id);

        expect($application->refresh())
            ->status->toBe(ApplicationStatus::Shortlisted)
            ->reviewer_id->toBe($recruiter->id);
    });

    it('cannot set New', function () {
        $application = recruitmentApplication();
        $this->actingAs(staffUser(AdminRole::Recruiter));

        Livewire::test(ApplicationsRelationManager::class, ['ownerRecord' => $application->candidate, 'pageClass' => ViewCandidate::class])
            ->call('updateTableColumnState', 'status', (string) $application->id, ApplicationStatus::New->value);

        expect($application->refresh()->status)->toBe(ApplicationStatus::Received);
    });

    it('sends a recruitment email about one application', function () {
        $application = recruitmentApplication(ApplicationStatus::Selected);
        $this->actingAs(staffUser(AdminRole::Recruiter));

        Livewire::test(ApplicationsRelationManager::class, ['ownerRecord' => $application->candidate, 'pageClass' => ViewCandidate::class])
            ->mountTableAction('sendEmail', $application)
            ->assertTableActionDataSet(['template' => EmailTemplateKey::OutcomeSelected->value])
            ->setTableActionData(['message' => 'Start on 1 March.'])
            ->callMountedTableAction()
            ->assertHasNoTableActionErrors();

        Mail::assertQueued(RecruitmentMail::class, fn (RecruitmentMail $mail) => $mail->key === EmailTemplateKey::OutcomeSelected);
    });

    it('calls the general application "Talent Network (general)"', function () {
        $application = recruitmentApplication();
        $this->actingAs(staffUser(AdminRole::Recruiter));

        Livewire::test(ApplicationsRelationManager::class, ['ownerRecord' => $application->candidate, 'pageClass' => ViewCandidate::class])
            ->assertSee(__('admin.applications.general'));
    });
});

it('anonymised profiles keep their numbers but offer no tags, notes or export', function () {
    $candidate = Candidate::factory()->verified()->create(['anonymised_at' => now()]);
    $this->actingAs(staffUser(AdminRole::SuperAdmin));

    Livewire::test(ViewCandidate::class, ['record' => $candidate->id])
        ->assertSee(__('admin.candidates.anonymised.heading'))
        ->assertDontSee(__('admin.recruitment.tags.edit'))
        ->assertActionHidden('exportData');

    expect(NotesRelationManager::canViewForRecord($candidate, ViewCandidate::class))->toBeFalse();
});
