<?php

use App\Livewire\TalentRegistration;
use App\Models\JobRole;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(fn () => Storage::fake('cvs'));

describe('step 1: about you', function () {
    it('needs the contact details', function () {
        Livewire::test(TalentRegistration::class)
            ->call('next')
            ->assertHasErrors(['name' => 'required', 'email' => 'required', 'phone' => 'required', 'country' => 'required', 'city' => 'required'])
            ->assertSet('step', 1);
    });

    it('rejects invalid details', function (array $answers, string $field) {
        Livewire::test(TalentRegistration::class)
            ->set(talentAnswers(1, $answers))
            ->call('next')
            ->assertHasErrors($field)
            ->assertSet('step', 1);
    })->with([
        'email' => [['email' => 'not-an-email'], 'email'],
        'short name' => [['name' => 'A'], 'name'],
        'phone with letters' => [['phone' => '0151 CALL ME'], 'phone'],
        'phone too short' => [['phone' => '123'], 'phone'],
        'unknown calling code' => [['phoneCountry' => 'XX'], 'phoneCountry'],
        'unknown country' => [['country' => 'ZZ'], 'country'],
        'unknown language' => [['preferredLocale' => 'fr'], 'preferredLocale'],
        'closed role' => [['role' => 'no-such-role'], 'role'],
    ]);

    it('opens step 2 when complete', function () {
        Livewire::test(TalentRegistration::class)
            ->set(talentAnswers(1))
            ->call('next')
            ->assertHasNoErrors()
            ->assertSet('step', 2)
            ->assertDispatched('talent-step', step: 2)
            ->assertSee(e(__('talent.step_counter', ['current' => 2, 'total' => 5])), false);
    });

    it('clears an error as soon as the answer is fixed', function () {
        Livewire::test(TalentRegistration::class)
            ->call('next')
            ->assertHasErrors(['name', 'email'])
            ->set('name', 'Ada Lovelace')
            ->assertHasNoErrors('name')
            ->assertHasErrors('email')
            ->set('email', 'still wrong')
            ->assertHasErrors(['email' => __('validation.email', ['attribute' => __('talent.fields.email')])]);
    });

    it('suggests the calling code of the chosen country', function () {
        Livewire::test(TalentRegistration::class)
            ->set('country', 'AT')
            ->assertSet('phoneCountry', 'AT');
    });
});

describe('step 2: experience and skills', function () {
    it('needs the experience details and at least one skill', function () {
        Livewire::test(TalentRegistration::class)
            ->set('step', 2)
            ->call('next')
            ->assertHasErrors(['discipline' => 'required', 'jobTitle' => 'required', 'experience' => 'required', 'skills' => 'required', 'arrangement' => 'required', 'availability' => 'required'])
            ->assertSet('step', 2);
    });

    it('rejects invalid details', function (array $answers, string $field) {
        Livewire::test(TalentRegistration::class)
            ->set('step', 2)
            ->set(talentAnswers(2, $answers))
            ->call('next')
            ->assertHasErrors($field)
            ->assertSet('step', 2);
    })->with([
        'unknown field' => [['discipline' => 'astrology'], 'discipline'],
        'unknown experience' => [['experience' => 'guru'], 'experience'],
        'not a LinkedIn link' => [['linkedin' => 'https://example.com/me'], 'linkedin'],
        'portfolio not a link' => [['portfolio' => 'my website'], 'portfolio'],
        'statement too long' => [['statement' => str_repeat('a', 2001)], 'statement'],
    ]);

    it('accepts a LinkedIn profile link', function () {
        Livewire::test(TalentRegistration::class)
            ->set('step', 2)
            ->set(talentAnswers(2, ['linkedin' => 'https://www.linkedin.com/in/ada', 'portfolio' => 'https://ada.dev']))
            ->call('next')
            ->assertHasNoErrors()
            ->assertSet('step', 3);
    });

    it('goes back to step 1 without losing answers', function () {
        Livewire::test(TalentRegistration::class)
            ->set(talentAnswers(1))
            ->call('next')
            ->call('back')
            ->assertSet('step', 1)
            ->assertSet('name', 'Ada Lovelace');
    });
});

describe('step 3: CV and consent', function () {
    it('needs a CV and the talent pool consent when no role is chosen', function () {
        Livewire::test(TalentRegistration::class)
            ->set(talentAnswers(1))
            ->set(talentAnswers(2))
            ->set('step', 3)
            ->call('submit')
            ->assertHasErrors(['cv' => 'required', 'consentTalentPool' => 'accepted'])
            ->assertHasNoErrors('consentApplication');
    });

    it('needs the application consent when applying for a role', function () {
        $role = JobRole::factory()->create();

        filledTalentForm(['consentTalentPool' => false], ['role' => $role->slug])
            ->call('submit')
            ->assertHasErrors(['consentApplication' => 'accepted'])
            ->assertHasNoErrors('consentTalentPool');
    });

    it('shows two unticked consent boxes, the application one only with a role', function () {
        $role = JobRole::factory()->create();

        Livewire::test(TalentRegistration::class)
            ->set('step', 3)
            ->assertSet('consentTalentPool', false)
            ->assertSee('wire:model.live="consentTalentPool"', false)
            ->assertDontSee('wire:model.live="consentApplication"', false)
            ->set('role', $role->slug)
            ->assertSet('consentApplication', false)
            ->assertSee('wire:model.live="consentApplication"', false)
            ->assertDontSee(' checked', false);
    });

    // Phase 9: PDF only. Extension, detected type and the first bytes (%PDF) must all say PDF.
    it('rejects files that are not a PDF', function (UploadedFile $file) {
        Livewire::test(TalentRegistration::class)
            ->set('cv', $file)
            ->assertHasErrors('cv');
    })->with([
        'jpg' => fn () => UploadedFile::fake()->image('photo.jpg'),
        // Outside tests Livewire detects the type from the file contents; in tests it uses the declared type.
        'image renamed to .pdf' => fn () => UploadedFile::fake()->createWithContent('cv.pdf', UploadedFile::fake()->image('photo.png', 40, 40)->getContent())->mimeType('image/png'),
        'old Word .doc' => fn () => UploadedFile::fake()->create('cv.doc', 100, 'application/msword'),
        'Word .docx' => fn () => UploadedFile::fake()->createWithContent('cv.docx', docxBytes()),
        'Word .docx renamed to .pdf' => fn () => UploadedFile::fake()->createWithContent('cv.pdf', docxBytes())->mimeType('application/pdf'),
        'text renamed to .pdf' => fn () => UploadedFile::fake()->createWithContent('cv.pdf', 'My CV, plain text')->mimeType('application/pdf'),
        'text' => fn () => UploadedFile::fake()->createWithContent('cv.txt', 'My CV'),
    ]);

    it('rejects a CV over 5 MB', function () {
        Livewire::test(TalentRegistration::class)
            ->set('step', 3)
            ->set('cv', UploadedFile::fake()->create('big.pdf', 6 * 1024, 'application/pdf'))
            ->assertHasErrors(['cv' => 'max'])
            ->assertSee(__('talent.errors.cv_size', ['size' => 5]));
    });

    it('explains the allowed file types in plain words', function () {
        Livewire::test(TalentRegistration::class)
            ->set('step', 3)
            ->set('cv', UploadedFile::fake()->image('photo.jpg'))
            ->assertSee(__('talent.errors.cv_type', ['size' => 5]))
            ->assertSee('PDF only, max 5 MB');
    });

    it('accepts a real PDF up to 5 MB', function (UploadedFile $file) {
        Livewire::test(TalentRegistration::class)
            ->set('cv', $file)
            ->assertHasNoErrors('cv');
    })->with([
        'small' => fn () => pdfUpload('cv.pdf'),
        'exactly 5 MB' => fn () => pdfUpload('cv.pdf', str_pad(cvPdf(), 5 * 1024 * 1024, ' ')),
    ]);

    it('tells candidates the CV must be a PDF of at most 5 MB', function () {
        Livewire::test(TalentRegistration::class)
            ->set('step', 3)
            ->assertSee('PDF only, max 5 MB')
            ->assertSeeHtml('accept=".pdf,application/pdf"');
    });
});

describe('submitting', function () {
    it('reopens the first step with a problem', function () {
        filledTalentForm(['name' => ''])
            ->call('submit')
            ->assertHasErrors(['name' => 'required'])
            ->assertSet('step', 1)
            ->assertDispatched('talent-step', step: 1);
    });
});

describe('restoring a saved draft', function () {
    it('reopens the saved step', function () {
        Livewire::test(TalentRegistration::class)
            ->set(talentAnswers(1))
            ->set(talentAnswers(2))
            ->call('resume', 3)
            ->assertSet('step', 3);
    });

    it('stops at the first incomplete step', function () {
        Livewire::test(TalentRegistration::class)
            ->set(talentAnswers(1))
            ->call('resume', 3)
            ->assertSet('step', 2);
    });

    it('drops a role that has closed since', function () {
        Livewire::test(TalentRegistration::class)
            ->set('role', 'closed-meanwhile')
            ->call('resume', 1)
            ->assertSet('role', '');
    });
});
