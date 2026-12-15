<?php

use App\Filament\Pages\RecruitmentBoard;
use App\Mail\RecruitmentMail;
use App\Models\Application;
use App\Models\EmailLog;
use App\Models\JobRole;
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

/** The statuses an application was moved to, from the activity log (not its creation). */
function statusChanges(Application $application): array
{
    return Activity::query()
        ->where('subject_type', Application::class)
        ->where('subject_id', $application->id)
        ->where('event', 'updated')
        ->get()
        ->map(fn (Activity $activity) => $activity->properties['attributes']['status'] ?? null)
        ->filter()
        ->values()
        ->all();
}

describe('access', function () {
    it('opens for recruiters and super admins', function (AdminRole $role) {
        $application = recruitmentApplication(candidate: ['name' => 'Grace Hopper']);
        $this->actingAs(staffUser($role));

        $this->get(RecruitmentBoard::getUrl())
            ->assertOk()
            ->assertSee('Grace Hopper')
            ->assertSee(ApplicationStatus::Received->label());
    })->with([AdminRole::Recruiter, AdminRole::SuperAdmin]);

    it('keeps content editors and guests out', function () {
        $this->get(RecruitmentBoard::getUrl())->assertRedirect('/admin/login');

        $this->actingAs(staffUser(AdminRole::ContentEditor));
        $this->get(RecruitmentBoard::getUrl())->assertForbidden();
    });

    it('shows every status as a column, in pipeline order', function () {
        $this->actingAs(staffUser(AdminRole::Recruiter));

        $columns = Livewire::test(RecruitmentBoard::class)->instance()->getColumns();

        expect(array_map(fn (array $column) => $column['status'], $columns))->toBe(ApplicationStatus::cases());
    });

    it('lets someone who may only look see the board without moving cards', function () {
        $application = recruitmentApplication();
        $viewer = staffUser(AdminRole::ContentEditor);
        $viewer->givePermissionTo('ViewAny:Application');
        $this->actingAs($viewer);

        Livewire::test(RecruitmentBoard::class)
            ->assertSee(__('admin.recruitment.board.read_only'))
            ->assertDontSeeHtml('draggable="true"')
            ->call('moveApplication', $application->id, ApplicationStatus::Shortlisted->value)
            ->assertForbidden();

        expect($application->refresh()->status)->toBe(ApplicationStatus::Received);
    });
});

describe('moving a card', function () {
    beforeEach(fn () => $this->actingAs($this->recruiter = staffUser(AdminRole::Recruiter)));

    it('saves and logs the new status when a card is dropped on Shortlisted', function () {
        $application = recruitmentApplication();
        $this->travel(1)->hours();

        Livewire::test(RecruitmentBoard::class)
            ->call('moveApplication', $application->id, ApplicationStatus::Shortlisted->value)
            ->assertNotified();

        $application->refresh();
        $log = Activity::query()->where('subject_type', Application::class)->where('subject_id', $application->id)->latest('id')->first();

        expect($application->status)->toBe(ApplicationStatus::Shortlisted)
            ->and($application->status_changed_at->isSameMinute(now()))->toBeTrue()
            ->and($log->causer_id)->toBe($this->recruiter->id)
            ->and($log->properties['old']['status'])->toBe(ApplicationStatus::Received->value)
            ->and($log->properties['attributes']['status'])->toBe(ApplicationStatus::Shortlisted->value);
    });

    it('offers the shortlisted email after the move and sends it when chosen', function () {
        $application = recruitmentApplication(candidate: ['preferred_locale' => 'de']);

        Livewire::test(RecruitmentBoard::class)
            ->call('moveApplication', $application->id, ApplicationStatus::Shortlisted->value)
            ->assertActionMounted('notify')
            ->assertActionDataSet(['template' => EmailTemplateKey::Shortlisted->value])
            ->setActionData(['message' => 'We will call you on Monday.'])
            ->callMountedAction()
            ->assertHasNoActionErrors();

        Mail::assertQueued(RecruitmentMail::class, fn (RecruitmentMail $mail) => $mail->hasTo($application->candidate->email)
            && $mail->key === EmailTemplateKey::Shortlisted
            && $mail->message === 'We will call you on Monday.'
            && $mail->locale === 'de');
        expect(EmailLog::sole())->template->toBe(EmailTemplateKey::Shortlisted->value);
    });

    it('sends nothing when the email is not wanted', function () {
        $application = recruitmentApplication();

        Livewire::test(RecruitmentBoard::class)
            ->call('moveApplication', $application->id, ApplicationStatus::Shortlisted->value)
            ->assertActionMounted('notify')
            ->unmountAction();

        expect($application->refresh()->status)->toBe(ApplicationStatus::Shortlisted);
        Mail::assertNothingQueued();
    });

    it('needs a message for an interview invitation', function () {
        $application = recruitmentApplication(ApplicationStatus::Shortlisted);

        Livewire::test(RecruitmentBoard::class)
            ->call('moveApplication', $application->id, ApplicationStatus::Interview->value)
            ->assertActionDataSet(['template' => EmailTemplateKey::InterviewInvitation->value])
            ->callMountedAction()
            ->assertHasActionErrors(['message' => 'required']);

        Mail::assertNothingQueued();
    });

    it('offers no email for statuses without one', function () {
        $application = recruitmentApplication();

        Livewire::test(RecruitmentBoard::class)
            ->call('moveApplication', $application->id, ApplicationStatus::UnderReview->value)
            ->assertActionNotMounted('notify');

        expect($application->refresh()->status)->toBe(ApplicationStatus::UnderReview);
    });

    it('never moves anything into or out of New', function () {
        $unconfirmed = recruitmentApplication(ApplicationStatus::New, ['email_verified_at' => null]);
        $received = recruitmentApplication();

        Livewire::test(RecruitmentBoard::class)
            ->call('moveApplication', $unconfirmed->id, ApplicationStatus::Shortlisted->value)
            ->assertNotified(__('admin.recruitment.refused.unconfirmed'))
            ->call('moveApplication', $received->id, ApplicationStatus::New->value)
            ->assertNotified(__('admin.recruitment.refused.to_new'));

        expect($unconfirmed->refresh()->status)->toBe(ApplicationStatus::New)
            ->and($received->refresh()->status)->toBe(ApplicationStatus::Received)
            ->and(statusChanges($received))->toBe([]);
    });

    it('marks New as locked and lets other cards be dragged', function () {
        recruitmentApplication(ApplicationStatus::New, ['email_verified_at' => null]);
        recruitmentApplication();

        Livewire::test(RecruitmentBoard::class)
            ->assertSeeHtml('data-status="new"')
            ->assertSeeHtml('data-locked="true"')
            ->assertSeeHtml('draggable="true"')
            ->assertSee(__('admin.recruitment.board.move_to'));
    });

    it('does nothing for a card that is already in that column', function () {
        $application = recruitmentApplication(ApplicationStatus::Shortlisted);

        Livewire::test(RecruitmentBoard::class)
            ->call('moveApplication', $application->id, ApplicationStatus::Shortlisted->value)
            ->assertActionNotMounted('notify');

        expect(statusChanges($application))->toBe([]);
    });

    it('does not offer an email to unconfirmed candidates', function () {
        $application = recruitmentApplication(candidate: ['email_verified_at' => null]);

        Livewire::test(RecruitmentBoard::class)
            ->call('moveApplication', $application->id, ApplicationStatus::Shortlisted->value)
            ->assertActionNotMounted('notify');

        expect($application->refresh()->status)->toBe(ApplicationStatus::Shortlisted);
        Mail::assertNothingQueued();
    });
});

describe('filters', function () {
    beforeEach(fn () => $this->actingAs(staffUser(AdminRole::Recruiter)));

    it('filters by role, general applications and reviewer', function () {
        $role = JobRole::factory()->create();
        $forRole = recruitmentApplication(candidate: ['name' => 'Role Person'], role: $role);
        $general = recruitmentApplication(candidate: ['name' => 'General Person']);
        $mine = recruitmentApplication(candidate: ['name' => 'Mine Person']);
        $mine->update(['reviewer_id' => auth()->id()]);

        Livewire::test(RecruitmentBoard::class)
            ->set('role', (string) $role->id)
            ->assertSee('Role Person')->assertDontSee('General Person')
            ->set('role', 'general')
            ->assertSee('General Person')->assertDontSee('Role Person')
            ->set('role', null)
            ->set('reviewer', 'mine')
            ->assertSee('Mine Person')->assertDontSee('General Person')
            ->set('reviewer', 'none')
            ->assertSee('General Person')->assertDontSee('Mine Person')
            ->call('resetFilters')
            ->assertSee('Role Person')->assertSee('Mine Person');
    });

    it('shows at most the set number of cards per column', function () {
        config(['talent.recruitment.board_limit' => 2]);
        foreach (range(1, 3) as $i) {
            recruitmentApplication();
        }

        $columns = Livewire::test(RecruitmentBoard::class)->instance()->getColumns();
        $received = collect($columns)->firstWhere('status', ApplicationStatus::Received);

        expect($received['count'])->toBe(3)
            ->and($received['cards'])->toHaveCount(2);
    });

    it('leaves anonymised profiles off the board', function () {
        $application = recruitmentApplication(ApplicationStatus::TalentPool, ['name' => 'Gone Person']);
        $application->candidate->forceFill(['anonymised_at' => now()])->save();

        Livewire::test(RecruitmentBoard::class)->assertDontSee('Gone Person');
    });
});
