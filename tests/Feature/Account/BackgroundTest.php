<?php

use App\Filament\Resources\Candidates\Pages\ViewCandidate;
use App\Filament\Resources\Candidates\RelationManagers\ActivitiesRelationManager;
use App\Livewire\Account\BackgroundForm;
use App\Models\CandidateEducation;
use App\Models\CandidateExperience;
use App\Services\Recruitment\Anonymiser;
use App\Services\Recruitment\CandidateDataExport;
use App\Support\AdminRole;
use Filament\Facades\Filament;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;

/*
| "Education & experience" on the candidate dashboard (Phase 11 addition).
*/

beforeEach(fn () => $this->useLocale('en'));

it('shows the page in both languages, in the menu', function (string $locale) {
    $candidate = accountCandidate();
    $candidate->educations()->create(['qualification' => 'MSc Data Science', 'institution' => 'University of Lagos', 'position' => 0]);

    $this->useLocale($locale)
        ->actingAs($candidate, 'candidate')
        ->get(accountUrl('account_background', $locale))
        ->assertOk()
        ->assertSeeLivewire(BackgroundForm::class)
        ->assertSee(__('account.background.title', [], $locale))
        ->assertSee(__('talent.background.educations.title', [], $locale))
        ->assertSee(__('talent.background.experiences.title', [], $locale))
        ->assertSee('MSc Data Science')
        ->assertSee(accountUrl('account_background', $locale), false)
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow');
})->with('locales');

it('uses the translated address', function () {
    expect(accountUrl('account_background', 'en'))->toEndWith('/en/account/background')
        ->and(accountUrl('account_background', 'de'))->toEndWith('/de/konto/werdegang');
});

it('sends guests to the login page', function () {
    $this->get(accountUrl('account_background'))->assertRedirect(accountUrl('account_login'));
});

it('fills the form with the saved lists', function () {
    $candidate = accountCandidate();
    $candidate->educations()->create(['qualification' => 'MSc', 'field_of_study' => 'Statistics', 'institution' => 'Uni', 'country' => 'NG', 'start_year' => 2015, 'end_year' => 2017, 'position' => 0]);
    $candidate->experiences()->create(['job_title' => 'Analyst', 'employer' => 'Babbage', 'started_on' => '2018-03-01', 'is_current' => true, 'position' => 0]);

    Livewire::actingAs($candidate, 'candidate')
        ->test(BackgroundForm::class)
        ->assertSet('educations.0.qualification', 'MSc')
        ->assertSet('educations.0.field', 'Statistics')
        ->assertSet('educations.0.country', 'NG')
        ->assertSet('educations.0.startYear', '2015')
        ->assertSet('experiences.0.jobTitle', 'Analyst')
        ->assertSet('experiences.0.start', '2018-03')
        ->assertSet('experiences.0.current', true);
});

it('saves both lists straight away, in order, and logs it', function () {
    $candidate = accountCandidate();
    $candidate->educations()->create(['qualification' => 'Old', 'institution' => 'Old school', 'position' => 0]);

    Livewire::actingAs($candidate, 'candidate')
        ->test(BackgroundForm::class)
        ->set('educations', [
            ['qualification' => 'MSc Data Science', 'field' => '', 'institution' => 'University of Lagos', 'country' => 'NG', 'startYear' => '2015', 'endYear' => '2017'],
            ['qualification' => 'BSc Mathematics', 'field' => '', 'institution' => 'University of Ibadan', 'country' => '', 'startYear' => '', 'endYear' => '2014'],
        ])
        ->set('experiences', [
            ['jobTitle' => 'Senior Analyst', 'employer' => 'Analytical Engines', 'location' => 'Berlin', 'start' => '2021-07', 'end' => '', 'current' => true, 'description' => ''],
        ])
        ->call('save')
        ->assertHasNoErrors()
        ->assertSet('saved', true)
        ->assertSee(__('account.background.saved'));

    $candidate->refresh();

    expect($candidate->educations->pluck('qualification')->all())->toBe(['MSc Data Science', 'BSc Mathematics'])
        ->and($candidate->experiences->sole()->employer)->toBe('Analytical Engines')
        ->and($candidate->experiences->sole()->is_current)->toBeTrue();

    $activity = Activity::query()->where('event', 'background_updated')->sole();

    expect($activity->subject_id)->toBe($candidate->id)
        ->and($activity->properties->get('educations'))->toBe(2)
        ->and($activity->properties->get('experiences'))->toBe(1);
});

it('removes everything when the rows are removed', function () {
    $candidate = accountCandidate();
    $candidate->educations()->create(['qualification' => 'MSc', 'institution' => 'Uni', 'position' => 0]);

    Livewire::actingAs($candidate, 'candidate')
        ->test(BackgroundForm::class)
        ->call('removeEducation', 0)
        ->call('save')
        ->assertHasNoErrors();

    expect(CandidateEducation::count())->toBe(0);
});

it('shows mistakes next to the fields and saves nothing', function () {
    $candidate = accountCandidate();

    Livewire::actingAs($candidate, 'candidate')
        ->test(BackgroundForm::class)
        ->set('educations', [['qualification' => 'MSc', 'field' => '', 'institution' => '', 'country' => '', 'startYear' => '', 'endYear' => '']])
        ->set('experiences', [['jobTitle' => 'Analyst', 'employer' => 'X', 'location' => '', 'start' => '2020-01', 'end' => '', 'current' => false, 'description' => '']])
        ->call('save')
        ->assertHasErrors(['educations.0.institution'])
        ->assertDispatched('account-invalid')
        ->assertSet('saved', false);

    expect(CandidateEducation::count())->toBe(0)
        ->and(CandidateExperience::count())->toBe(0);
});

it('only ever changes the logged-in candidate\'s lists', function () {
    $ada = accountCandidate(['email' => 'ada@example.com']);
    $bob = accountCandidate(['email' => 'bob@example.com']);
    $bob->educations()->create(['qualification' => 'Bob degree', 'institution' => 'Bob school', 'position' => 0]);

    Livewire::actingAs($ada, 'candidate')
        ->test(BackgroundForm::class)
        ->assertDontSee('Bob degree')
        ->set('educations', [])
        ->call('save');

    expect($bob->educations()->pluck('qualification')->all())->toBe(['Bob degree']);
});

it('shows the lists to recruiters in the admin', function () {
    Filament::setCurrentPanel('admin');
    $candidate = accountCandidate();
    $candidate->educations()->create(['qualification' => 'MSc Data Science', 'institution' => 'University of Lagos', 'country' => 'NG', 'start_year' => 2015, 'end_year' => 2017, 'position' => 0]);
    $candidate->experiences()->create(['job_title' => 'Senior Analyst', 'employer' => 'Analytical Engines', 'started_on' => '2021-07-01', 'is_current' => true, 'position' => 0]);

    $this->actingAs(staffUser(AdminRole::Recruiter), 'web');

    Livewire::test(ViewCandidate::class, ['record' => $candidate->id])
        ->assertSee(__('admin.candidates.sections.educations'))
        ->assertSee('MSc Data Science')
        ->assertSee('University of Lagos, Nigeria')
        ->assertSee('2015')
        ->assertSee(__('admin.candidates.sections.experiences'))
        ->assertSee('Senior Analyst')
        ->assertSee('Analytical Engines');
});

it('says so in the admin when there are none', function () {
    Filament::setCurrentPanel('admin');
    $candidate = accountCandidate();

    $this->actingAs(staffUser(AdminRole::Recruiter), 'web');

    Livewire::test(ViewCandidate::class, ['record' => $candidate->id])
        ->assertSee(__('admin.candidates.fields.no_educations'))
        ->assertSee(__('admin.candidates.fields.no_experiences'));
});

it('shows a dashboard save in the candidate\'s activity log', function () {
    Filament::setCurrentPanel('admin');
    $candidate = accountCandidate();

    Livewire::actingAs($candidate, 'candidate')->test(BackgroundForm::class)->call('save');

    $this->actingAs(staffUser(AdminRole::Recruiter), 'web');

    Livewire::test(ActivitiesRelationManager::class, ['ownerRecord' => $candidate, 'pageClass' => ViewCandidate::class])
        ->assertSee(__('admin.candidates.activity.events.background_updated'));
});

it('puts the lists in the data export and removes them when anonymised', function () {
    $candidate = accountCandidate();
    $candidate->educations()->create(['qualification' => 'MSc Data Science', 'institution' => 'University of Lagos', 'position' => 0]);
    $candidate->experiences()->create(['job_title' => 'Analyst', 'employer' => 'Babbage', 'started_on' => '2018-03-01', 'ended_on' => '2020-01-01', 'position' => 0]);

    $data = app(CandidateDataExport::class)->data($candidate->fresh());

    expect($data['education'][0]['qualification'])->toBe('MSc Data Science')
        ->and($data['work_experience'][0])->toMatchArray(['job_title' => 'Analyst', 'started_on' => '2018-03', 'ended_on' => '2020-01', 'is_current' => false]);

    app(Anonymiser::class)->anonymise($candidate->fresh(), 'erasure_request');

    expect(CandidateEducation::count())->toBe(0)
        ->and(CandidateExperience::count())->toBe(0);
});
