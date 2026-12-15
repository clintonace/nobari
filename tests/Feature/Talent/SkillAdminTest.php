<?php

use App\Filament\Resources\Skills\Pages\ManageSkills;
use App\Filament\Resources\Skills\SkillResource;
use App\Models\Skill;
use App\Support\AdminRole;
use Database\Seeders\SkillSeeder;
use Filament\Actions\Testing\TestAction;
use Livewire\Livewire;

it('lets recruiters and super admins manage skills', function (AdminRole $role) {
    $this->actingAs(staffUser($role))->get(SkillResource::getUrl('index'))->assertOk();
})->with([AdminRole::Recruiter, AdminRole::SuperAdmin]);

it('keeps content editors out', function () {
    $this->actingAs(staffUser(AdminRole::ContentEditor))->get(SkillResource::getUrl('index'))->assertForbidden();
});

it('sends guests to the login page', function () {
    $this->get(SkillResource::getUrl('index'))->assertRedirect('/admin/login');
});

describe('managing skills', function () {
    beforeEach(fn () => $this->actingAs(staffUser(AdminRole::Recruiter)));

    it('adds an approved skill', function () {
        Livewire::test(ManageSkills::class)
            ->callAction('create', data: ['name' => 'dbt', 'is_approved' => true])
            ->assertHasNoFormErrors();

        expect(Skill::sole())->name->toBe('dbt')->slug->toBe('dbt')->is_approved->toBeTrue();
    });

    it('refuses a skill that already exists in another spelling', function () {
        Skill::factory()->create(['name' => 'Power BI']);

        Livewire::test(ManageSkills::class)
            ->callAction('create', data: ['name' => 'power  bi'])
            ->assertHasFormErrors(['name']);

        expect(Skill::count())->toBe(1);
    });

    it('approves a skill a candidate added', function () {
        $skill = Skill::factory()->create(['name' => 'Kubernetes']);

        Livewire::test(ManageSkills::class)
            ->assertCanSeeTableRecords([$skill])
            ->callAction(TestAction::make('approve')->table($skill));

        expect($skill->refresh()->is_approved)->toBeTrue();
    });

    it('approves several skills at once', function () {
        $skills = Skill::factory()->count(3)->create();

        Livewire::test(ManageSkills::class)
            ->selectTableRecords($skills->modelKeys())
            ->callAction(TestAction::make('approve')->table()->bulk());

        expect(Skill::where('is_approved', false)->count())->toBe(0);
    });

    it('shows how many skills wait for review', function () {
        Skill::factory()->count(2)->create();
        Skill::factory()->approved()->create();

        expect(SkillResource::getNavigationBadge())->toBe('2');
    });
});

it('seeds a starter list of approved skills', function () {
    $this->seed(SkillSeeder::class);
    $this->seed(SkillSeeder::class);

    expect(Skill::count())->toBe(count(SkillSeeder::SKILLS))
        ->and(Skill::where('is_approved', false)->count())->toBe(0);
});
