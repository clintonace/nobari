<?php

use App\Jobs\ParseCvJob;
use App\Livewire\TalentRegistration;
use App\Mail\CandidateVerificationMail;
use App\Models\Candidate;
use App\Support\Talent\TemporaryCv;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

/*
| CV autofill in the Talent Network form (Phase 7). The queue is synchronous
| in tests, so a dropped CV is read straight away unless Queue::fake() is used.
| Ollama is faked.
*/

beforeEach(function () {
    Storage::fake('cv_uploads');
    Storage::fake('cvs');
    Mail::fake();
});

function cvUpload(?string $bytes = null, string $name = 'ada-cv.pdf'): UploadedFile
{
    return UploadedFile::fake()->createWithContent($name, $bytes ?? cvPdf());
}

/** The form after a CV was dropped on the autofill zone. */
function autofilledForm(?string $bytes = null, string $name = 'ada-cv.pdf', string $locale = 'en'): Testable
{
    app()->setLocale($locale);

    return Livewire::test(TalentRegistration::class)->set('autofillFile', cvUpload($bytes, $name));
}

it('offers the CV upload at the top of step 1, in both languages', function (string $locale, string $text) {
    app()->setLocale($locale);

    Livewire::test(TalentRegistration::class)
        ->assertSeeHtml('id="talent-autofill"')
        ->assertSee($text);
})->with([
    ['en', 'Upload your CV to fill this form automatically, or fill it in manually.'],
    ['de', 'Laden Sie Ihren Lebenslauf hoch, um dieses Formular automatisch auszufüllen, oder füllen Sie es selbst aus.'],
]);

it('does not offer it without an Ollama address', function () {
    config(['services.ollama.url' => null]);

    Livewire::test(TalentRegistration::class)
        ->assertDontSeeHtml('id="talent-autofill"')
        ->set('autofillFile', cvUpload())
        ->assertSet('cvToken', null);
});

it('keeps the CV in a private temporary folder and queues the job', function () {
    Queue::fake();

    $component = autofilledForm();
    $token = $component->get('cvToken');

    expect($token)->toMatch('/^[A-Za-z0-9]{40}$/');
    Storage::disk('cv_uploads')->assertExists("{$token}/cv.pdf");
    Storage::disk('cvs')->assertDirectoryEmpty('/');
    Queue::assertPushed(ParseCvJob::class, fn (ParseCvJob $job) => $job->token === $token);

    $component->assertSet('autofillState', 'reading')
        ->assertSeeHtml('wire:poll.2s="checkAutofill"')
        ->assertSee('Getting ready to read your CV');

    expect(config('filesystems.disks.cv_uploads.root'))->toStartWith(storage_path('app/private'))
        ->and(config('filesystems.disks.cv_uploads.serve'))->toBeFalse();
});

it('fills in the form from the CV', function () {
    fakeOllama();

    autofilledForm()
        ->assertSet('autofillState', 'done')
        ->assertSet('name', 'Ada Lovelace')
        ->assertSet('email', 'ada.lovelace@example.com')
        ->assertSet('phoneCountry', 'DE')
        ->assertSet('phone', '15123456789')
        ->assertSet('country', 'DE')
        ->assertSet('city', 'Berlin')
        ->assertSet('jobTitle', 'Senior Data Analyst')
        ->assertSet('experience', 'lead')
        ->assertSet('skills', ['SQL', 'Power BI', 'Python', 'Excel'])
        ->assertSet('linkedin', 'https://www.linkedin.com/in/ada-lovelace/')
        ->assertSet('portfolio', 'https://ada.dev')
        ->assertSee('We filled in 10 fields from your CV. Please check them.')
        ->assertDispatched('talent-autofilled')
        ->assertDontSeeHtml('wire:poll');
});

it('fills in the form in German too', function () {
    fakeOllama();

    autofilledForm(cvPdf(), 'ada-cv.pdf', 'de')
        ->assertSet('name', 'Ada Lovelace')
        ->assertSee('Wir haben 10 Felder aus Ihrem Lebenslauf ausgefüllt.');
});

it('never overwrites an answer that was already given', function () {
    fakeOllama();
    app()->setLocale('en');

    Livewire::test(TalentRegistration::class)
        ->set('name', 'Augusta Ada King')
        ->set('skills', ['Mathematics'])
        ->set('autofillFile', cvUpload())
        ->assertSet('name', 'Augusta Ada King')
        ->assertSet('skills', ['Mathematics'])
        ->assertSet('email', 'ada.lovelace@example.com');
});

it('highlights the required fields the CV did not fill in', function () {
    fakeOllama(sampleCvReply(['city' => null, 'phone' => null]));

    // No phone in the CV text either.
    $lines = array_values(array_filter(sampleCvLines(), fn (string $line) => ! str_starts_with($line, 'Phone')));

    $highlighted = fn (string $html, string $id) => (bool) preg_match('/<(?:input|select)[^>]*id="'.$id.'"[^>]*\sdata-attention[\s>]/', $html);

    $component = autofilledForm(cvPdf($lines))
        ->assertSee('Still to fill in on this step: Phone number, City.');

    expect($highlighted($component->html(), 'talent-city'))->toBeTrue()
        ->and($highlighted($component->html(), 'talent-phone'))->toBeTrue()
        ->and($highlighted($component->html(), 'talent-name'))->toBeFalse();

    $component->set(talentAnswers(1))
        ->call('next')
        ->assertSet('step', 2)
        ->assertSee('Still to fill in on this step: Main field, Preferred way of working, Available to start.');

    expect($highlighted($component->html(), 'talent-discipline'))->toBeTrue()
        ->and($highlighted($component->html(), 'talent-jobTitle'))->toBeFalse();
});

it('falls back to the contact details when the answer is not JSON', function () {
    fakeOllama('Here is the candidate: Ada Lovelace from Berlin.');

    autofilledForm()
        ->assertSet('autofillState', 'partial')
        ->assertSet('email', 'ada.lovelace@example.com')
        ->assertSet('phone', '15123456789')
        ->assertSet('linkedin', 'https://www.linkedin.com/in/ada-lovelace/')
        ->assertSet('name', '')
        ->assertSee('We read your contact details, but not the rest of your CV.');
});

it('falls back to the manual form when Ollama is down, and the form still submits', function () {
    ollamaDown();

    $component = autofilledForm()
        ->assertSet('autofillState', 'partial')
        ->assertSee('Please fill in the other fields yourself.');

    $component->set(array_merge(talentAnswers(1, ['email' => 'ada.lovelace@example.com']), talentAnswers(2), ['consentTalentPool' => true]))
        ->set('step', 3)
        ->call('submit')
        ->assertHasNoErrors()
        ->assertSet('step', 4);

    expect(Candidate::query()->where('email', 'ada.lovelace@example.com')->exists())->toBeTrue();
});

it('gives up after 30 seconds and lets the visitor carry on', function () {
    Queue::fake();

    $component = autofilledForm()->assertSet('autofillState', 'reading');

    $this->travel(29)->seconds();
    $component->call('checkAutofill')->assertSet('autofillState', 'reading');

    $this->travel(2)->seconds();
    $component->call('checkAutofill')
        ->assertSet('autofillState', 'failed')
        ->assertSet('autofillError', 'timeout')
        ->assertSee('Reading your CV is taking longer than usual. Please fill in the form yourself.')
        ->assertDontSeeHtml('wire:poll');
});

it('uses the contact details found before it timed out', function () {
    Queue::fake();
    $component = autofilledForm();

    TemporaryCv::find($component->get('cvToken'))->updateStatus([
        'stage' => TemporaryCv::ANALYSING,
        'contact' => ['email' => 'ada.lovelace@example.com', 'phone' => null, 'linkedin_url' => null],
    ]);

    $component->call('checkAutofill')->assertSee('Filling in the form from your CV');

    $this->travel(31)->seconds();
    $component->call('checkAutofill')
        ->assertSet('autofillState', 'partial')
        ->assertSet('email', 'ada.lovelace@example.com');
});

it('explains a scanned CV and keeps it as the CV', function () {
    fakeOllama();

    autofilledForm(cvPdf([]))
        ->assertSet('autofillState', 'failed')
        ->assertSet('autofillError', 'no_text')
        ->assertSee('Your CV looks like a scanned image, so we could not read it.')
        ->assertSee('Your CV (ada-cv.pdf) is attached to your application.');

    Http::assertNothingSent();
});

// Phase 9: PDF only, checked by extension, detected type and the first bytes (%PDF).
it('refuses anything that is not a PDF', function (UploadedFile $file) {
    Queue::fake();
    app()->setLocale('en');

    Livewire::test(TalentRegistration::class)
        ->set('autofillFile', $file)
        ->assertHasErrors(['autofillFile'])
        ->assertSee('Please upload your CV as a PDF file (PDF only, max 5 MB).')
        ->assertSet('cvToken', null);

    Queue::assertNothingPushed();
    expect(Storage::disk('cv_uploads')->allFiles())->toBe([]);
})->with([
    'image' => fn () => UploadedFile::fake()->image('photo.jpg'),
    'Word file' => fn () => UploadedFile::fake()->createWithContent('cv.docx', docxBytes()),
    'Word file renamed to .pdf' => fn () => UploadedFile::fake()->createWithContent('cv.pdf', docxBytes()),
    'text renamed to .pdf' => fn () => UploadedFile::fake()->createWithContent('cv.pdf', str_repeat('My CV is plain text. ', 20)),
]);

it('accepts a real PDF for autofill', function () {
    Queue::fake();

    Livewire::test(TalentRegistration::class)
        ->set('autofillFile', pdfUpload('ada-cv.pdf'))
        ->assertHasNoErrors(['autofillFile'])
        ->assertNotSet('cvToken', null);
});

it('pauses the reading after too many uploads but keeps the CV', function () {
    Queue::fake();
    config(['talent.autofill.rate_limit.attempts' => 2]);

    $component = Livewire::test(TalentRegistration::class);

    foreach (range(1, 3) as $attempt) {
        $component->set('autofillFile', cvUpload());
    }

    $component->assertSet('autofillState', 'failed')
        ->assertSet('autofillError', 'busy')
        ->assertSee('Automatic reading is paused for a few minutes.');

    Queue::assertPushed(ParseCvJob::class, 2);
    expect(TemporaryCv::find($component->get('cvToken')))->not->toBeNull()
        ->and(Storage::disk('cv_uploads')->directories())->toHaveCount(1);
});

it('saves nothing before Submit, then moves the CV into place', function () {
    fakeOllama();

    $component = autofilledForm();
    $token = $component->get('cvToken');

    expect(Candidate::query()->count())->toBe(0);

    $component->set(['discipline' => 'data_analysis', 'arrangement' => 'hybrid', 'availability' => 'one_month', 'consentTalentPool' => true])
        ->set('step', 3)
        ->assertSee('uploaded at the start of the form')
        ->call('submit')
        ->assertHasNoErrors()
        ->assertSet('step', 4);

    $candidate = Candidate::query()->sole();

    expect($candidate->email)->toBe('ada.lovelace@example.com')
        ->and($candidate->cv_original_name)->toBe('ada-cv.pdf')
        ->and($candidate->cv_mime)->toBe('application/pdf')
        ->and($candidate->cv_path)->toEndWith('.pdf');

    Storage::disk('cvs')->assertExists($candidate->cv_path);
    expect(Storage::disk('cvs')->get($candidate->cv_path))->toBe(cvPdf());
    Storage::disk('cv_uploads')->assertMissing($token);
    Mail::assertQueued(CandidateVerificationMail::class);
});

it('uses a CV chosen on step 3 instead, and deletes the autofill one', function () {
    fakeOllama();

    $component = autofilledForm();
    $token = $component->get('cvToken');

    $component->set(array_merge(talentAnswers(2), talentAnswers(3, ['cv' => pdfUpload('newer-cv.pdf')])))
        ->set('step', 3)
        ->call('submit')
        ->assertHasNoErrors();

    expect(Candidate::query()->sole()->cv_original_name)->toBe('newer-cv.pdf');
    Storage::disk('cv_uploads')->assertMissing($token);
});

it('records that autofill was used and how many of its fields were changed', function () {
    fakeOllama();

    autofilledForm()
        ->set([
            'name' => 'Ada King',          // changed
            'phone' => '0151 23456789',    // same number, written differently: not a change
            'city' => 'Hamburg',           // changed
            'skills' => ['SQL', 'Power BI', 'Python', 'Excel', 'R'], // changed
            'discipline' => 'data_analysis', 'arrangement' => 'hybrid', 'availability' => 'one_month',
            'consentTalentPool' => true,
        ])
        ->set('step', 3)
        ->call('submit')
        ->assertHasNoErrors();

    $candidate = Candidate::query()->sole();

    expect($candidate->autofill_used)->toBeTrue()
        ->and($candidate->fields_edited_count)->toBe(3);
});

it('records no autofill for a form filled in by hand', function () {
    filledTalentForm()->call('submit')->assertHasNoErrors();

    expect(Candidate::query()->sole())
        ->autofill_used->toBeFalse()
        ->fields_edited_count->toBe(0);
});

it('can remove the autofill CV, which then has to be chosen on step 3', function () {
    fakeOllama();

    $component = autofilledForm();
    $token = $component->get('cvToken');

    $component->call('removeAutofillCv')
        ->assertSet('cvToken', null)
        ->assertSet('autofillState', '')
        ->assertSet('name', 'Ada Lovelace');

    Storage::disk('cv_uploads')->assertMissing($token);

    $component->set(array_merge(talentAnswers(2), ['consentTalentPool' => true]))
        ->set('step', 3)
        ->call('submit')
        ->assertHasErrors(['cv' => 'required']);
});

it('replaces an earlier autofill CV with a new one', function () {
    fakeOllama();

    $component = autofilledForm();
    $first = $component->get('cvToken');

    $component->set('autofillFile', cvUpload(name: 'ada-cv-2026.pdf'));

    expect($component->get('cvToken'))->not->toBe($first);
    Storage::disk('cv_uploads')->assertMissing($first);
});

it('does not let the visitor pick someone else\'s upload', function () {
    $component = Livewire::test(TalentRegistration::class);

    expect(fn () => $component->set('cvToken', str_repeat('a', 40)))->toThrow(CannotUpdateLockedPropertyException::class);
});
