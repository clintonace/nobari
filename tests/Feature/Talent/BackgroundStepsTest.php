<?php

use App\Livewire\TalentRegistration;
use App\Mail\CandidateVerificationMail;
use App\Models\Candidate;
use App\Models\CandidateEducation;
use App\Models\CandidateExperience;
use App\Services\Talent\CandidateBackground;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;

/*
| Phase 11 addition: after Submit (step 3) the person is registered, then two
| optional steps follow: 4 Education and 5 Work experience.
*/

beforeEach(function () {
    Storage::fake('cvs');
    Storage::fake('public');
    Mail::fake();
});

function anEducation(array $overrides = []): array
{
    return array_merge([
        'qualification' => 'MSc Data Science',
        'field' => 'Statistics',
        'institution' => 'University of Lagos',
        'country' => 'NG',
        'startYear' => '2015',
        'endYear' => '2017',
    ], $overrides);
}

function anExperience(array $overrides = []): array
{
    return array_merge([
        'jobTitle' => 'Data Analyst',
        'employer' => 'Babbage and Co.',
        'location' => 'London',
        'start' => '2018-03',
        'end' => '2021-06',
        'current' => false,
        'description' => 'Reports and dashboards.',
    ], $overrides);
}

describe('submitting step 3', function () {
    it('registers the person and opens the optional education step', function () {
        filledTalentForm()
            ->call('submit')
            ->assertHasNoErrors()
            ->assertNoRedirect()
            ->assertSet('step', 4)
            ->assertDispatched('talent-registered')
            ->assertSee(__('talent.background.registered_title'))
            ->assertSee(__('talent.background.educations.title'));

        $candidate = Candidate::sole();

        expect(session(TalentRegistration::REGISTERED_SESSION))->toBe(['candidate' => $candidate->id, 'outcome' => 'created', 'cv' => $candidate->cv_path]);
        Mail::assertQueued(CandidateVerificationMail::class);
    });

    it('starts the optional steps empty, never with what the profile holds', function () {
        $existing = Candidate::factory()->verified()->create(['email' => 'ada@example.com']);
        $existing->educations()->create(['qualification' => 'Secret degree', 'institution' => 'Somewhere', 'position' => 0]);

        filledTalentForm()
            ->call('submit')
            ->assertSet('step', 4)
            ->assertSet('educations', [CandidateBackground::blankEducation()])
            ->assertDontSee('Secret degree');
    });

    it('cannot be sent twice', function () {
        $form = filledTalentForm()->call('submit')->assertSet('step', 4);

        $form->set(talentAnswers(3))->call('submit');

        expect(Candidate::count())->toBe(1);
        Mail::assertQueuedCount(1);
    });

    it('does not let the browser change which profile the steps save to', function () {
        $other = Candidate::factory()->create();

        filledTalentForm()->call('submit')->set('registeredId', $other->id);
    })->throws(CannotUpdateLockedPropertyException::class);
});

describe('step 4, education', function () {
    it('saves the qualifications and goes on to step 5', function () {
        filledTalentForm()
            ->call('submit')
            ->set('educations', [anEducation(), anEducation(['qualification' => 'BSc Mathematics', 'field' => '', 'country' => '', 'startYear' => '', 'endYear' => '2014'])])
            ->call('saveEducation')
            ->assertHasNoErrors()
            ->assertSet('step', 5);

        $educations = Candidate::sole()->educations;

        expect($educations)->toHaveCount(2)
            ->and($educations[0]->qualification)->toBe('MSc Data Science')
            ->and($educations[0]->field_of_study)->toBe('Statistics')
            ->and($educations[0]->country)->toBe('NG')
            ->and($educations[0]->start_year)->toBe(2015)
            ->and($educations[0]->end_year)->toBe(2017)
            ->and($educations[1]->qualification)->toBe('BSc Mathematics')
            ->and($educations[1]->field_of_study)->toBeNull()
            ->and($educations[1]->start_year)->toBeNull();
    });

    it('drops empty rows and accepts none at all', function () {
        filledTalentForm()
            ->call('submit')
            ->call('saveEducation')
            ->assertHasNoErrors()
            ->assertSet('step', 5);

        expect(CandidateEducation::count())->toBe(0);
    });

    it('needs a qualification and an institution in a started row', function () {
        filledTalentForm()
            ->call('submit')
            ->set('educations', [anEducation(['qualification' => '', 'institution' => ''])])
            ->call('saveEducation')
            ->assertHasErrors(['educations.0.qualification', 'educations.0.institution'])
            ->assertSet('step', 4);

        expect(CandidateEducation::count())->toBe(0);
    });

    it('refuses an end year before the start year', function () {
        filledTalentForm()
            ->call('submit')
            ->set('educations', [anEducation(['startYear' => '2018', 'endYear' => '2016'])])
            ->call('saveEducation')
            ->assertHasErrors(['educations.0.endYear']);
    });

    it('refuses an unknown country', function () {
        filledTalentForm()
            ->call('submit')
            ->set('educations', [anEducation(['country' => 'XX'])])
            ->call('saveEducation')
            ->assertHasErrors(['educations.0.country']);
    });

    it('adds and removes rows, up to the maximum', function () {
        config(['talent.background.max_educations' => 2]);

        filledTalentForm()
            ->call('submit')
            ->call('addEducation')
            ->call('addEducation')
            ->assertCount('educations', 2)
            ->call('removeEducation', 0)
            ->assertCount('educations', 1);
    });

    it('can be skipped without saving', function () {
        filledTalentForm()
            ->call('submit')
            ->set('educations', [anEducation()])
            ->call('skip')
            ->assertSet('step', 5);

        expect(CandidateEducation::count())->toBe(0);
    });
});

describe('step 5, work experience', function () {
    it('saves the jobs and finishes on the thank-you page', function () {
        filledTalentForm()
            ->call('submit')
            ->call('saveEducation')
            ->set('experiences', [anExperience(), anExperience(['jobTitle' => 'Senior Data Analyst', 'employer' => 'Analytical Engines', 'start' => '2021-07', 'end' => '', 'current' => true])])
            ->call('finish')
            ->assertHasNoErrors()
            ->assertRedirect(url(localizedPath('join_thanks', 'en')));

        $experiences = Candidate::sole()->experiences;

        expect($experiences)->toHaveCount(2)
            ->and($experiences[0]->job_title)->toBe('Data Analyst')
            ->and($experiences[0]->started_on->format('Y-m-d'))->toBe('2018-03-01')
            ->and($experiences[0]->ended_on->format('Y-m-d'))->toBe('2021-06-01')
            ->and($experiences[0]->is_current)->toBeFalse()
            ->and($experiences[1]->is_current)->toBeTrue()
            ->and($experiences[1]->ended_on)->toBeNull()
            ->and(session()->has(TalentRegistration::REGISTERED_SESSION))->toBeFalse();
    });

    it('needs an end month unless it is the current job', function () {
        filledTalentForm()
            ->call('submit')
            ->call('skip')
            ->set('experiences', [anExperience(['end' => ''])])
            ->call('finish')
            ->assertHasErrors(['experiences.0.end'])
            ->assertNoRedirect();
    });

    it('refuses an end before the start and a start in the future', function () {
        filledTalentForm()
            ->call('submit')
            ->call('skip')
            ->set('experiences', [
                anExperience(['start' => '2020-05', 'end' => '2019-01']),
                anExperience(['start' => now()->addMonths(2)->format('Y-m'), 'end' => '', 'current' => true]),
            ])
            ->call('finish')
            ->assertHasErrors(['experiences.0.end', 'experiences.1.start']);

        expect(CandidateExperience::count())->toBe(0);
    });

    it('goes back to step 4 but not to the submitted steps', function () {
        filledTalentForm()
            ->call('submit')
            ->call('skip')
            ->call('back')
            ->assertSet('step', 4)
            ->call('back')
            ->assertSet('step', 4)
            ->call('next')
            ->assertSet('step', 4);
    });

    it('"Skip and finish" ends on the thank-you page', function () {
        filledTalentForm()
            ->call('submit')
            ->call('skip')
            ->set('experiences', [anExperience()])
            ->call('skip')
            ->assertRedirect(url(localizedPath('join_thanks', 'en')));

        expect(CandidateExperience::count())->toBe(0);
    });

    it('hands the analytics event on to the thank-you page once', function () {
        filledTalentForm()->call('submit')->call('skip')->call('skip');

        expect(session('talent.submitted'))->toBe('manual');
    });
});

describe('a page refresh', function () {
    it('reopens step 4 for the profile just registered', function () {
        filledTalentForm()->call('submit');

        $candidate = Candidate::sole();

        Livewire::test(TalentRegistration::class)
            ->assertSet('step', 4)
            ->assertSet('registeredId', $candidate->id)
            ->set('educations', [anEducation()])
            ->call('saveEducation')
            ->assertSet('step', 5);

        expect($candidate->educations()->count())->toBe(1);
    });

    it('starts a new form once the steps are finished', function () {
        filledTalentForm()->call('submit')->call('skip')->call('skip');

        Livewire::test(TalentRegistration::class)
            ->assertSet('step', 1)
            ->assertSet('registeredId', null);
    });

    it('starts a new form when the profile no longer exists', function () {
        session()->put(TalentRegistration::REGISTERED_SESSION, ['candidate' => 999999, 'outcome' => 'created']);

        Livewire::test(TalentRegistration::class)->assertSet('step', 1);
    });
});

describe('an email that belongs to a confirmed profile', function () {
    it('holds the lists until the owner confirms, then applies them', function () {
        $existing = Candidate::factory()->verified()->create(['email' => 'ada@example.com']);
        $existing->experiences()->create(['job_title' => 'Old job', 'employer' => 'Old employer', 'started_on' => '2010-01-01', 'ended_on' => '2012-01-01', 'position' => 0]);

        filledTalentForm()
            ->call('submit')
            ->set('educations', [anEducation()])
            ->call('saveEducation')
            ->set('experiences', [anExperience()])
            ->call('finish')
            ->assertRedirect(url(localizedPath('join_thanks', 'en')));

        $existing->refresh();

        // Nothing changes until the owner clicks the link.
        expect($existing->educations)->toHaveCount(0)
            ->and($existing->experiences->pluck('job_title')->all())->toBe(['Old job'])
            ->and($existing->pending_update['background']['educations'][0]['qualification'])->toBe('MSc Data Science')
            ->and($existing->pending_update['background']['experiences'][0]['job_title'])->toBe('Data Analyst');

        $this->get(CandidateVerificationMail::url($existing))->assertSessionHas('talent_confirmation', 'updated');

        $existing->refresh();

        expect($existing->pending_update)->toBeNull()
            ->and($existing->educations->pluck('qualification')->all())->toBe(['MSc Data Science'])
            ->and($existing->experiences->pluck('job_title')->all())->toBe(['Data Analyst']);
    });

    it('keeps the current lists when the owner never confirms', function () {
        $existing = Candidate::factory()->verified()->create(['email' => 'ada@example.com']);
        $existing->educations()->create(['qualification' => 'Real degree', 'institution' => 'Real school', 'position' => 0]);

        filledTalentForm()
            ->call('submit')
            ->set('educations', [anEducation()])
            ->call('saveEducation');

        expect($existing->educations()->pluck('qualification')->all())->toBe(['Real degree']);
    });
});
