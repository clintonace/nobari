<?php

use App\Filament\Resources\Candidates\Pages\ViewCandidate;
use App\Livewire\TalentRegistration;
use App\Models\Candidate;
use App\Support\AdminRole;
use App\Support\Talent\CvFormMapper;
use App\Support\Talent\CvScan;
use App\Support\Talent\FillMethod;
use App\Support\Talent\TemporaryCv;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

/*
| "Scan my CV and copy" and the copy panel in the Talent Network form
| (Phase 9). The queue is synchronous in tests, so a CV is scanned (and read
| by Ollama) as soon as it is dropped. The scanner and Ollama are faked.
*/

beforeEach(function () {
    Storage::fake('cv_uploads');
    Storage::fake('cvs');
    Mail::fake();
    app()->setLocale('en');
});

/** The form after a CV was dropped at the top of step 1 with $method chosen. */
function formWithCv(string $method = 'scanner', string $locale = 'en'): Testable
{
    app()->setLocale($locale);

    return Livewire::test(TalentRegistration::class)
        ->set('fillMethod', $method)
        ->set('autofillFile', pdfUpload('ada-cv.pdf'));
}

/** @return list<Request> requests sent to $host */
function sentTo(string $host): array
{
    return collect(Http::recorded())->map(fn (array $pair) => $pair[0])
        ->filter(fn (Request $request) => str_contains($request->url(), $host))
        ->values()->all();
}

function ollamaPrompt(): string
{
    return (string) collect(sentTo('ollama.test')[0]->data()['messages'])->last()['content'];
}

describe('choosing how to fill in the form', function () {
    it('offers AI, the scanner and filling in by hand, in both languages', function (string $locale, array $texts) {
        fakeScanner();
        app()->setLocale($locale);

        Livewire::test(TalentRegistration::class)
            ->assertSet('fillMethod', 'ai')
            ->assertSeeHtml('value="ai"')
            ->assertSeeHtml('value="scanner"')
            ->assertSeeHtml('value="manual"')
            ->assertSeeInOrder($texts);
    })->with([
        'English' => ['en', ['How would you like to fill in the form?', 'Fill with AI', 'Scan my CV and copy', 'Fill in manually', 'You can switch at any time.']],
        'German' => ['de', ['Wie möchten Sie das Formular ausfüllen?', 'Mit KI ausfüllen', 'Lebenslauf scannen und kopieren', 'Selbst ausfüllen', 'Sie können jederzeit wechseln.']],
    ]);

    it('only offers the scanner when it is set up', function () {
        Livewire::test(TalentRegistration::class)
            ->assertSee('Fill with AI')
            ->assertDontSee('Scan my CV and copy')
            ->set('fillMethod', 'scanner')
            ->assertSet('fillMethod', 'ai');
    });

    it('offers the scanner without Ollama', function () {
        config(['services.ollama.url' => null]);
        fakeScanner();

        Livewire::test(TalentRegistration::class)
            ->assertSet('fillMethod', 'scanner')
            ->assertDontSee('Fill with AI')
            ->assertSee('Upload your CV to see it next to the form and copy from it.');
    });

    it('asks for no CV at the top when filling in by hand', function () {
        fakeScanner();

        Livewire::test(TalentRegistration::class)
            ->set('fillMethod', 'manual')
            ->assertDontSeeHtml('id="talent-autofill"')
            ->set('autofillFile', pdfUpload())
            ->assertSet('cvToken', fn (?string $token) => $token !== null);
    });
});

describe('the copy panel', function () {
    beforeEach(fn () => fakeScanner());

    it('shows the CV beside the form, split into blocks to copy', function () {
        $form = formWithCv()->assertSet('scanState', 'done');
        $token = $form->get('cvToken');

        $form->assertSeeHtml('data-split')
            ->assertSeeHtml('data-copy-panel')
            ->assertSee('Your CV is ready. Copy from it into the form.')
            ->assertSeeHtml('src="/talent/cv-scan/'.$token.'/1?expires=')
            ->assertSee('Page 1 of 1 of your CV')
            ->assertSee(['Page view', 'Text view', 'Click a field in the form, then click a part of your CV to fill it in.'])
            ->assertSee(['Ada Lovelace', 'Data engineer with eight years of experience', 'Python, SQL, dbt, Airflow, Power BI, Docker'])
            ->assertSeeHtml('aria-label="Copy: Data engineer with eight years of experience')
            ->assertSeeHtml('aria-label="Copy the section Experience"')
            ->assertSee('Top of your CV');

        // Page view: a box per block; text view: every block but the section headings.
        expect(substr_count($form->html(), 'data-block '))->toBe(9 + 6);
    });

    it('lists the CV by section in the text view', function () {
        $form = formWithCv();

        $form->assertSeeInOrder(['Top of your CV', 'Ada Lovelace', 'Profile', 'Data engineer', 'Experience', 'Senior Data Engineer', 'Led a team of four', 'Skills', 'Python, SQL']);
    });

    it('puts "Copy section" on section headings only, with the whole section', function () {
        $token = formWithCv()->get('cvToken');
        $blocks = collect(CvScan::for(TemporaryCv::find($token))->pages()[0]['blocks'])->keyBy('text');

        expect($blocks->filter(fn (array $block) => $block['starts_section'])->keys()->all())->toBe(['Profile', 'Experience', 'Skills'])
            ->and($blocks['Experience']['section_text'])->toBe("Senior Data Engineer, Analytical Engines Ltd\n\n• Led a team of four engineers that moved 40 nightly jobs to Airflow.\n• Cut reporting costs by 30% with incremental dbt models.");
    });

    it('shows the contacts it found as chips that fill in their field in one click', function () {
        $form = formWithCv()
            ->assertSeeHtml('data-chip="email"')
            ->assertSeeHtml('data-chip="phone"')
            ->assertSeeHtml('data-chip="linkedin"')
            ->assertSee(['ada.lovelace@example.com', '+44 20 7946 0958', 'linkedin.com/in/ada-lovelace-demo'])
            ->assertSeeHtml('aria-label="Use ada.lovelace@example.com as your email address"');

        [$country, $number] = CvFormMapper::phone('+44 20 7946 0958', 'DE');

        $form->call('useDetected', 'email')
            ->assertSet('email', 'ada.lovelace@example.com')
            ->assertDispatched('talent-filled', message: 'Filled in: Email address')
            ->call('useDetected', 'phone')
            ->assertSet('phoneCountry', $country)
            ->assertSet('phone', $number)
            ->call('useDetected', 'linkedin')
            ->assertSet('linkedin', 'https://www.linkedin.com/in/ada-lovelace-demo');
    });

    it('fills in only the contacts it found itself', function () {
        formWithCv()
            ->set('name', 'Ada')
            ->call('useDetected', 'name')
            ->assertSet('name', 'Ada')
            ->assertNotDispatched('talent-filled');
    });

    // Phase 11 addition: the panel stays on step 3 too (and steps 4-5, see SavedCvScanTest).
    it('stays beside the form on every step', function () {
        formWithCv()
            ->set(talentAnswers(1))
            ->call('next')
            ->assertSet('step', 2)
            ->assertSeeHtml('data-split')
            ->set(talentAnswers(2))
            ->call('next')
            ->assertSet('step', 3)
            ->assertSeeHtml('data-split')
            ->assertSeeHtml('id="talent-cv-panel"');
    });

    it('opens as a sheet on phones with "View CV"', function () {
        formWithCv()
            ->assertSeeHtml('id="talent-view-cv"')
            ->assertSee('View CV')
            ->assertSeeHtml('x-on:talent-open-cv.window=');
    });

    it('is in German too', function () {
        formWithCv(locale: 'de')
            ->assertSee(['Ihr Lebenslauf ist bereit.', 'Ihr Lebenslauf', 'Seitenansicht', 'Textansicht', 'Lebenslauf ansehen', 'In Ihrem Lebenslauf gefunden', 'Kopf Ihres Lebenslaufs'])
            ->assertSeeHtml('aria-label="Den Abschnitt Experience kopieren"');
    });

    it('goes away with the CV', function () {
        formWithCv()
            ->call('removeAutofillCv')
            ->assertSet('scanState', '')
            ->assertDontSeeHtml('data-split')
            ->assertSeeHtml('id="talent-autofill"');

        expect(Storage::disk('cv_uploads')->allFiles())->toBe([]);
    });
});

describe('the copy panel for other CVs', function () {
    it('leaves out chips for contacts that were not found', function () {
        fakeScanner(sampleScan(['detected' => ['emails' => [], 'phones' => [], 'urls' => [], 'linkedin' => null]]));

        formWithCv()->assertDontSeeHtml('data-chip=')->assertDontSee('Found in your CV');
    });

    it('notes that the text of a scanned image was read automatically', function () {
        fakeScanner(sampleScan(['method' => 'ocr']));

        formWithCv()->assertSee('Your CV is a scanned image, so its text was read automatically.');
    });
});

describe('switching', function () {
    it('reads the scanned text with AI after scanning', function () {
        fakeScanner();
        fakeOllama();

        formWithCv()
            ->set('fillMethod', 'ai')
            ->assertSet('autofillState', 'done')
            ->assertSet('name', 'Ada Lovelace');

        expect(sentTo('scanner.test'))->toHaveCount(1)
            ->and(ollamaPrompt())->toContain("## Experience\nSenior Data Engineer, Analytical Engines Ltd");
    });

    it('scans before AI reads the CV, and shows that scan when switching', function () {
        fakeScanner();
        fakeOllama();

        $form = formWithCv('ai')->assertSet('autofillState', 'done');

        expect(ollamaPrompt())->toContain("## Profile\nData engineer with eight years");

        $form->set('fillMethod', 'scanner')
            ->assertSet('scanState', 'done')
            ->assertSeeHtml('data-copy-panel');

        expect(sentTo('scanner.test'))->toHaveCount(1);
    });

    it('keeps the CV when switching to filling in by hand', function () {
        fakeScanner();

        formWithCv()
            ->set('fillMethod', 'manual')
            ->assertDontSeeHtml('data-copy-panel')
            ->assertSee('Your CV (ada-cv.pdf) is attached to your application.')
            ->set('step', 3)
            ->assertSee('uploaded at the start of the form');
    });

    it('remembers the choice with the other answers in the browser', function () {
        expect(TalentRegistration::DRAFT_FIELDS)->toContain('fillMethod');
    });
});

describe('when the scanner fails', function () {
    it('keeps the CV, and AI and filling in by hand still work', function () {
        scannerDown();
        fakeOllama();

        $form = formWithCv()
            ->assertSet('scanState', 'failed')
            ->assertSee('Scanning is not available right now.')
            ->assertSee('You can try again, fill with AI or fill in the form yourself.')
            ->assertSee('Try again')
            ->assertDontSeeHtml('data-copy-panel')
            ->assertSet('cvToken', fn (?string $token) => $token !== null);

        // AI reads the PDF's own text instead
        $form->set('fillMethod', 'ai')
            ->assertSet('autofillState', 'done')
            ->assertSet('name', 'Ada Lovelace');
        expect(ollamaPrompt())->not->toContain('## ');

        $form->set('fillMethod', 'manual')
            ->set(talentAnswers(2))
            ->set('consentTalentPool', true)
            ->set('step', 3)
            ->call('submit')
            ->assertHasNoErrors();

        expect(Candidate::sole())
            ->name->toBe('Ada Lovelace')
            ->fill_method->toBe(FillMethod::Manual)
            ->cv_path->not->toBeNull();
    });

    it('fills in the form with AI when the scanner is down', function () {
        scannerDown();
        fakeOllama();

        formWithCv('ai')
            ->assertSet('autofillState', 'done')
            ->assertSet('name', 'Ada Lovelace');

        expect(ollamaPrompt())->not->toContain('## ');
    });

    it('explains a password-protected CV, without "Try again"', function () {
        fakeScanner(422, 'password_protected');

        formWithCv()
            ->assertSet('scanError', 'password_protected')
            ->assertSee('Your CV is protected with a password, so we cannot show it.')
            ->assertDontSee('Try again');
    });

    it('tries again when asked', function () {
        config(['services.cv_scanner.url' => 'http://scanner.test']);
        Http::preventStrayRequests();
        $calls = 0;
        Http::fake(['scanner.test/scan' => function () use (&$calls) {
            return ++$calls === 1 ? Http::response(['error' => 'busy'], 503) : Http::response(sampleScan());
        }]);

        formWithCv()
            ->assertSet('scanState', 'failed')
            ->call('retryScan')
            ->assertSet('scanState', 'done')
            ->assertSeeHtml('data-copy-panel');
    });

    it('gives up after a minute', function () {
        fakeScanner();
        Queue::fake();

        $form = formWithCv()
            ->assertSet('scanState', 'scanning')
            ->assertSee('Scanning your CV…')
            ->assertSeeHtml('wire:poll.2s="checkScan"');

        $this->travel(61)->seconds();

        $form->call('checkScan')
            ->assertSet('scanState', 'failed')
            ->assertSee('Scanning your CV is taking longer than usual.')
            ->assertDontSeeHtml('wire:poll');
    });

    it('pauses scanning after too many uploads, but keeps the CV', function () {
        fakeScanner();
        foreach (range(1, (int) config('talent.scanner.rate_limit.attempts')) as $attempt) {
            RateLimiter::hit('cv-scan:127.0.0.1', 600);
        }

        formWithCv()
            ->assertSet('scanError', 'busy')
            ->assertSee('Scanning is paused for a few minutes.')
            ->assertSet('cvToken', fn (?string $token) => $token !== null);

        expect(sentTo('scanner.test'))->toBe([]);
    });
});

describe('saving how the form was filled in', function () {
    it('saves the method that was used', function (string $method, Closure $fakes, string $saved) {
        $fakes();

        filledTalentForm()
            ->set('fillMethod', $method)
            ->set('autofillFile', pdfUpload('ada-cv.pdf'))
            ->set('step', 3)
            ->call('submit')
            ->assertHasNoErrors();

        expect(Candidate::sole()->fill_method)->toBe(FillMethod::from($saved));
    })->with([
        'scanner' => ['scanner', fn () => fakeScanner(), 'scanner'],
        'AI' => ['ai', fn () => fakeOllama(), 'ai'],
        'by hand, with the CV uploaded first' => ['manual', fn () => fakeScanner(), 'manual'],
        'scanner that was down' => ['scanner', fn () => scannerDown(), 'manual'],
    ]);

    it('saves "manual" when no CV was uploaded at the top', function () {
        fakeScanner();

        filledTalentForm(['fillMethod' => 'scanner'])->call('submit')->assertHasNoErrors();

        expect(Candidate::sole()->fill_method)->toBe(FillMethod::Manual);
    });

    it('shows recruiters how the form was filled in', function () {
        $this->actingAs(staffUser(AdminRole::Recruiter));
        $candidate = Candidate::factory()->verified()->create(['fill_method' => FillMethod::Scanner]);

        Livewire::test(ViewCandidate::class, ['record' => $candidate->id])
            ->assertSee('Form filled in with')
            ->assertSee('CV scanner (copied from the CV)');
    });
});
