<?php

use App\Filament\Resources\Applications\ApplicationResource;
use App\Filament\Resources\Applications\Pages\ListApplications;
use App\Mail\RecruitmentMail;
use App\Models\Application;
use App\Models\EmailLog;
use App\Models\JobRole;
use App\Models\Tag;
use App\Support\AdminRole;
use App\Support\Email\EmailTemplateKey;
use App\Support\Talent\ApplicationStatus;
use Database\Seeders\EmailTemplateSeeder;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;

beforeEach(function () {
    Mail::fake();
    $this->seed(EmailTemplateSeeder::class);
});

describe('access', function () {
    it('lists applications for recruiters and super admins', function (AdminRole $role) {
        recruitmentApplication(candidate: ['name' => 'Katherine Johnson']);
        $this->actingAs(staffUser($role));

        $this->get(ApplicationResource::getUrl())->assertOk()->assertSee('Katherine Johnson');
    })->with([AdminRole::Recruiter, AdminRole::SuperAdmin]);

    it('keeps content editors out', function () {
        $this->actingAs(staffUser(AdminRole::ContentEditor));

        $this->get(ApplicationResource::getUrl())->assertForbidden();
    });

    it('has no create, edit or delete: applications go with their candidate', function () {
        $application = recruitmentApplication();
        $this->actingAs(staffUser(AdminRole::Recruiter));

        expect(ApplicationResource::hasPage('create'))->toBeFalse()
            ->and(ApplicationResource::hasPage('edit'))->toBeFalse()
            ->and(auth()->user()->can('delete', $application))->toBeFalse();

        $this->actingAs(staffUser(AdminRole::SuperAdmin));
        Livewire::test(ListApplications::class)->assertTableBulkActionDoesNotExist('delete');
    });

    it('hides the bulk actions from someone who may only look', function () {
        recruitmentApplication();
        $viewer = staffUser(AdminRole::ContentEditor);
        $viewer->givePermissionTo('ViewAny:Application', 'View:Application');
        $this->actingAs($viewer);

        Livewire::test(ListApplications::class)
            ->assertTableBulkActionHidden('changeStatus')
            ->assertTableBulkActionHidden('assignReviewer')
            ->assertTableBulkActionHidden('addTag')
            ->assertTableBulkActionHidden('sendEmail');
    });
});

describe('bulk actions', function () {
    beforeEach(fn () => $this->actingAs($this->recruiter = staffUser(AdminRole::Recruiter)));

    it('changes the status of the selected applications, logged, skipping unconfirmed ones', function () {
        $a = recruitmentApplication();
        $b = recruitmentApplication(ApplicationStatus::UnderReview);
        $unconfirmed = recruitmentApplication(ApplicationStatus::New, ['email_verified_at' => null]);

        Livewire::test(ListApplications::class)
            ->callTableBulkAction('changeStatus', [$a, $b, $unconfirmed], ['status' => ApplicationStatus::Assessment->value])
            ->assertHasNoTableBulkActionErrors()
            ->assertNotified();

        expect($a->refresh()->status)->toBe(ApplicationStatus::Assessment)
            ->and($b->refresh()->status)->toBe(ApplicationStatus::Assessment)
            ->and($unconfirmed->refresh()->status)->toBe(ApplicationStatus::New)
            ->and(Activity::query()->where('subject_type', Application::class)->where('event', 'updated')->where('causer_id', $this->recruiter->id)->count())->toBe(2);
    });

    it('does not offer New as a status', function () {
        $a = recruitmentApplication();

        Livewire::test(ListApplications::class)
            ->callTableBulkAction('changeStatus', [$a], ['status' => ApplicationStatus::New->value])
            ->assertHasTableBulkActionErrors(['status']);

        expect($a->refresh()->status)->toBe(ApplicationStatus::Received);
    });

    it('adds tags to the candidates, creating new tags once', function () {
        $a = recruitmentApplication();
        $b = recruitmentApplication();
        $existing = Tag::named('German B2');
        $a->candidate->tags()->attach(Tag::named('Keep'));

        Livewire::test(ListApplications::class)
            ->callTableBulkAction('addTag', [$a, $b], ['tags' => ['german b2', 'Relocation']])
            ->assertHasNoTableBulkActionErrors();

        expect(Tag::count())->toBe(3)
            ->and($a->candidate->tags()->pluck('name')->all())->toEqualCanonicalizing(['German B2', 'Keep', 'Relocation'])
            ->and($b->candidate->tags()->pluck('id')->all())->toContain($existing->id);
    });

    it('sends a templated email to each candidate in their language, skipping unconfirmed ones', function () {
        $en = recruitmentApplication(ApplicationStatus::Interview, ['preferred_locale' => 'en']);
        $de = recruitmentApplication(ApplicationStatus::Interview, ['preferred_locale' => 'de']);
        $unconfirmed = recruitmentApplication(ApplicationStatus::New, ['email_verified_at' => null]);

        Livewire::test(ListApplications::class)
            ->callTableBulkAction('sendEmail', [$en, $de, $unconfirmed], [
                'template' => EmailTemplateKey::InterviewInvitation->value,
                'message' => "Tuesday 10:00\nhttps://meet.example.com/abc",
            ])
            ->assertHasNoTableBulkActionErrors();

        Mail::assertQueuedCount(2);
        Mail::assertQueued(RecruitmentMail::class, fn (RecruitmentMail $mail) => $mail->hasTo($de->candidate->email) && $mail->locale === 'de');
        Mail::assertNotQueued(RecruitmentMail::class, fn (RecruitmentMail $mail) => $mail->hasTo($unconfirmed->candidate->email));
        expect(EmailLog::query()->where('template', EmailTemplateKey::InterviewInvitation->value)->count())->toBe(2);
    });

    it('needs a message for invitations', function () {
        $a = recruitmentApplication(ApplicationStatus::Assessment);

        Livewire::test(ListApplications::class)
            ->callTableBulkAction('sendEmail', [$a], ['template' => EmailTemplateKey::AssessmentInvitation->value, 'message' => ''])
            ->assertHasTableBulkActionErrors(['message' => 'required']);

        Mail::assertNothingQueued();
    });

    it('only sends recruitment emails', function () {
        $a = recruitmentApplication();

        Livewire::test(ListApplications::class)
            ->callTableBulkAction('sendEmail', [$a], ['template' => EmailTemplateKey::RecruiterAlert->value])
            ->assertHasTableBulkActionErrors(['template']);

        Mail::assertNothingQueued();
    });

    it('assigns a reviewer, logged', function () {
        $a = recruitmentApplication();
        $colleague = staffUser(AdminRole::Recruiter);

        Livewire::test(ListApplications::class)
            ->callTableBulkAction('assignReviewer', [$a], ['reviewer_id' => $colleague->id])
            ->assertHasNoTableBulkActionErrors();

        $log = Activity::query()->where('subject_type', Application::class)->where('subject_id', $a->id)->where('event', 'updated')->sole();

        expect($a->refresh()->reviewer_id)->toBe($colleague->id)
            ->and($log->properties['attributes']['reviewer_id'])->toBe($colleague->id);
    });

    it('only offers staff who can work on applications as reviewers', function () {
        $editor = staffUser(AdminRole::ContentEditor);
        $a = recruitmentApplication();

        Livewire::test(ListApplications::class)
            ->callTableBulkAction('assignReviewer', [$a], ['reviewer_id' => $editor->id])
            ->assertHasTableBulkActionErrors(['reviewer_id']);

        expect($a->refresh()->reviewer_id)->toBeNull();
    });
});

describe('filters', function () {
    beforeEach(fn () => $this->actingAs(staffUser(AdminRole::Recruiter)));

    it('filters by status, role, reviewer and tag', function () {
        $role = JobRole::factory()->create();
        $forRole = recruitmentApplication(ApplicationStatus::Shortlisted, role: $role);
        $general = recruitmentApplication();
        $general->update(['reviewer_id' => auth()->id()]);
        $general->candidate->tags()->attach($tag = Tag::named('Relocation'));

        Livewire::test(ListApplications::class)
            ->filterTable('status', [ApplicationStatus::Shortlisted->value])
            ->assertCanSeeTableRecords([$forRole])->assertCanNotSeeTableRecords([$general])
            ->resetTableFilters()
            ->filterTable('role', 'general')
            ->assertCanSeeTableRecords([$general])->assertCanNotSeeTableRecords([$forRole])
            ->resetTableFilters()
            ->filterTable('reviewer', 'mine')
            ->assertCanSeeTableRecords([$general])->assertCanNotSeeTableRecords([$forRole])
            ->resetTableFilters()
            ->filterTable('tags', [$tag->id])
            ->assertCanSeeTableRecords([$general])->assertCanNotSeeTableRecords([$forRole]);
    });

    it('shows the general application as "Talent Network (general)"', function () {
        recruitmentApplication();

        Livewire::test(ListApplications::class)->assertSee(__('admin.applications.general'));
    });
});
