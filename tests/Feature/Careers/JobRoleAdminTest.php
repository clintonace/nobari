<?php

use App\Filament\Resources\JobRoles\JobRoleResource;
use App\Filament\Resources\JobRoles\Pages\CreateJobRole;
use App\Filament\Resources\JobRoles\Pages\EditJobRole;
use App\Filament\Resources\JobRoles\Pages\ListJobRoles;
use App\Filament\Resources\JobRoles\Schemas\JobRolePublishing;
use App\Models\JobRole;
use App\Support\AdminRole;
use App\Support\Careers\JobStatus;
use Filament\Actions\Testing\TestAction;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;

/** @return array<string, mixed> */
function roleForm(array $overrides = []): array
{
    return $overrides + [
        'title.en' => 'Data Analyst',
        'summary.en' => 'Turn raw data into decisions.',
        'responsibilities.en' => "Clean data\nBuild reports",
        'required_skills.en' => ['SQL'],
        'status' => JobStatus::Published->value,
        'deadline' => now(config('careers.timezone'))->addMonth()->toDateString(),
        'slug' => 'data-analyst',
        'workstream' => 'data_analysis',
        'work_arrangement' => 'hybrid',
        'engagement_type' => 'full_time',
        'city' => 'Berlin',
        'country' => 'DE',
    ];
}

describe('access', function () {
    it('lets recruiters and super admins manage roles', function (AdminRole $role) {
        $record = JobRole::factory()->create();
        $this->actingAs(staffUser($role));

        $this->get(JobRoleResource::getUrl('index'))->assertOk();
        $this->get(JobRoleResource::getUrl('create'))->assertOk();
        $this->get(JobRoleResource::getUrl('edit', ['record' => $record]))->assertOk();
    })->with([AdminRole::Recruiter, AdminRole::SuperAdmin]);

    it('keeps content editors out of recruitment', function () {
        $record = JobRole::factory()->create();
        $this->actingAs(staffUser(AdminRole::ContentEditor));

        $this->get(JobRoleResource::getUrl('index'))->assertForbidden();
        $this->get(JobRoleResource::getUrl('create'))->assertForbidden();
        $this->get(JobRoleResource::getUrl('edit', ['record' => $record]))->assertForbidden();
    });

    it('sends guests to the login page', function () {
        $this->get(JobRoleResource::getUrl('index'))->assertRedirect('/admin/login');
    });
});

describe('managing roles', function () {
    beforeEach(fn () => $this->actingAs(staffUser(AdminRole::Recruiter)));

    it('lists roles with their status', function () {
        $roles = JobRole::factory()->count(2)->create();
        $draft = JobRole::factory()->draft()->create();

        Livewire::test(ListJobRoles::class)
            ->assertCanSeeTableRecords($roles->push($draft))
            ->filterTable('status', JobStatus::Draft->value)
            ->assertCanSeeTableRecords([$draft])
            ->assertCanNotSeeTableRecords($roles->take(2));
    });

    it('creates a role that appears on the careers page', function () {
        Livewire::test(CreateJobRole::class)
            ->fillForm(roleForm())
            ->call('create')
            ->assertHasNoFormErrors();

        $role = JobRole::query()->where('slug', 'data-analyst')->firstOrFail();

        expect($role->getTranslation('title', 'en'))->toBe('Data Analyst')
            ->and($role->status)->toBe(JobStatus::Published)
            ->and($role->published_at)->not->toBeNull()
            ->and($role->skillList('required_skills'))->toBe(['SQL']);

        auth()->logout();
        $this->useLocale('en')->get('/en/careers')->assertSee('Data Analyst');
        $this->useLocale('en')->get('/en')->assertSee('Data Analyst');
    });

    it('suggests the slug from the English title', function () {
        Livewire::test(CreateJobRole::class)
            ->fillForm(['title.en' => 'Junior BI Developer'])
            ->assertSchemaStateSet(['slug' => 'junior-bi-developer']);
    });

    it('requires the English text and the role details', function () {
        Livewire::test(CreateJobRole::class)
            ->fillForm(roleForm(['title.en' => '', 'summary.en' => '', 'responsibilities.en' => '', 'required_skills.en' => [], 'slug' => '', 'workstream' => null]))
            ->call('create')
            ->assertHasFormErrors([
                'title.en' => 'required',
                'summary.en' => 'required',
                'responsibilities.en' => 'required',
                'required_skills.en' => 'required',
                'slug' => 'required',
                'workstream' => 'required',
            ]);
    });

    it('rejects badly formed and duplicate slugs', function () {
        JobRole::factory()->create(['slug' => 'taken']);

        Livewire::test(CreateJobRole::class)->fillForm(roleForm(['slug' => 'Not A Slug!']))->call('create')->assertHasFormErrors(['slug' => 'regex']);
        Livewire::test(CreateJobRole::class)->fillForm(roleForm(['slug' => 'taken']))->call('create')->assertHasFormErrors(['slug' => 'unique']);
    });

    it('does not publish a role with a deadline in the past, but allows it on a draft', function () {
        $yesterday = now(config('careers.timezone'))->subDay()->toDateString();

        Livewire::test(CreateJobRole::class)
            ->fillForm(roleForm(['deadline' => $yesterday]))
            ->call('create')
            ->assertHasFormErrors(['deadline' => 'after_or_equal']);

        Livewire::test(CreateJobRole::class)
            ->fillForm(roleForm(['deadline' => $yesterday, 'status' => JobStatus::Draft->value]))
            ->call('create')
            ->assertHasNoFormErrors();
    });

    it('checks the salary range', function () {
        Livewire::test(CreateJobRole::class)
            ->fillForm(roleForm(['salary_min' => 60000, 'salary_max' => 50000]))
            ->call('create')
            ->assertHasFormErrors(['salary_max' => 'gte']);
    });

    it('edits a role and logs the change in the recruitment log', function () {
        $role = JobRole::factory()->create();

        Livewire::test(EditJobRole::class, ['record' => $role->getRouteKey()])
            ->fillForm(['title.en' => 'Lead Data Analyst'])
            ->call('save')
            ->assertHasNoFormErrors();

        expect($role->fresh()->getTranslation('title', 'en'))->toBe('Lead Data Analyst');

        $activity = Activity::query()->where('log_name', 'recruitment')->latest('id')->first();

        expect($activity->subject_id)->toBe($role->id)
            ->and($activity->causer_id)->toBe(auth()->id());
    });

    it('closes a published role from the table', function () {
        $role = JobRole::factory()->create();

        Livewire::test(ListJobRoles::class)
            ->callAction(TestAction::make('close')->table($role));

        expect($role->fresh()->status)->toBe(JobStatus::Closed);
    });

    it('only offers Close on published roles', function () {
        $draft = JobRole::factory()->draft()->create();

        Livewire::test(ListJobRoles::class)
            ->assertActionHidden(TestAction::make('close')->table($draft));
    });

});

describe('publishing', function () {
    beforeEach(fn () => $this->actingAs(staffUser(AdminRole::Recruiter)));

    it('offers Draft, Publish immediately, Schedule and Closed', function () {
        expect(JobRolePublishing::options())->toBe([
            'draft' => 'Draft (not visible)',
            'published' => 'Publish immediately',
            'scheduled' => 'Schedule for later',
            'closed' => 'Closed',
        ]);
    });

    it('only shows the publish date when scheduling', function (string $status, bool $visible) {
        $form = Livewire::test(CreateJobRole::class)->fillForm(['status' => $status]);

        $visible ? $form->assertFormFieldVisible('published_at') : $form->assertFormFieldHidden('published_at');
    })->with([
        'draft' => ['draft', false],
        'publish immediately' => ['published', false],
        'schedule' => ['scheduled', true],
        'closed' => ['closed', false],
    ]);

    it('publishes immediately without a date', function () {
        $this->freezeSecond();

        Livewire::test(CreateJobRole::class)
            ->fillForm(roleForm(['status' => 'published']))
            ->call('create')
            ->assertHasNoFormErrors();

        $role = JobRole::query()->where('slug', 'data-analyst')->firstOrFail();

        expect($role->status)->toBe(JobStatus::Published)
            ->and($role->published_at->equalTo(now()))->toBeTrue()
            ->and($role->isOpen())->toBeTrue();
    });

    it('schedules a role for a future time, entered in Berlin time', function () {
        config(['careers.timezone' => 'Europe/Berlin']);
        $this->travelTo(Carbon::parse('2026-12-10 09:00:00', 'UTC'));

        Livewire::test(CreateJobRole::class)
            ->fillForm(roleForm(['status' => 'scheduled', 'published_at' => '2026-12-15 08:00:00']))
            ->call('create')
            ->assertHasNoFormErrors();

        $role = JobRole::query()->where('slug', 'data-analyst')->firstOrFail();

        expect($role->status)->toBe(JobStatus::Published)
            ->and($role->published_at->utc()->toDateTimeString())->toBe('2026-12-15 07:00:00')
            ->and($role->isScheduled())->toBeTrue()
            ->and(JobRole::query()->listed()->count())->toBe(0);
    });

    it('needs a future date to schedule', function (?string $date, string $rule) {
        Livewire::test(CreateJobRole::class)
            ->fillForm(roleForm(['status' => 'scheduled', 'published_at' => $date]))
            ->call('create')
            ->assertHasFormErrors(['published_at' => $rule]);
    })->with([
        'missing' => [null, 'required'],
        'in the past' => [fn () => now(config('careers.timezone'))->subHour()->toDateTimeString(), 'after'],
    ]);

    it('saves drafts without a date, even when one was scheduled', function () {
        $role = JobRole::factory()->create(['published_at' => now()->addWeek()]);

        Livewire::test(EditJobRole::class, ['record' => $role->getRouteKey()])
            ->assertSchemaStateSet(['status' => 'scheduled'])
            ->fillForm(['status' => 'draft'])
            ->call('save')
            ->assertHasNoFormErrors();

        expect($role->fresh()->status)->toBe(JobStatus::Draft)
            ->and($role->fresh()->published_at)->toBeNull();
    });

    it('publishes a scheduled role at once when switched to Publish immediately', function () {
        $this->freezeSecond();
        $role = JobRole::factory()->create(['published_at' => now()->addWeek()]);

        Livewire::test(EditJobRole::class, ['record' => $role->getRouteKey()])
            ->fillForm(['status' => 'published'])
            ->call('save')
            ->assertHasNoFormErrors();

        expect($role->fresh()->published_at->equalTo(now()))->toBeTrue()
            ->and($role->fresh()->isOpen())->toBeTrue();
    });

    it('keeps the original publish date of a live role and labels it as live', function () {
        $role = JobRole::factory()->create(['published_at' => '2026-11-01 10:00:00']);

        expect(JobRolePublishing::options($role)['published'])->toBe('Published (live)');

        Livewire::test(EditJobRole::class, ['record' => $role->getRouteKey()])
            ->assertSchemaStateSet(['status' => 'published'])
            ->assertFormFieldHidden('published_at')
            ->fillForm(['title.en' => 'Renamed role'])
            ->call('save')
            ->assertHasNoFormErrors();

        expect($role->fresh()->published_at->toDateTimeString())->toBe('2026-11-01 10:00:00');
    });

    it('shows scheduled roles as Scheduled in the list', function () {
        JobRole::factory()->create(['published_at' => now()->addDay()]);

        Livewire::test(ListJobRoles::class)->assertSee('Scheduled');
    });
});
