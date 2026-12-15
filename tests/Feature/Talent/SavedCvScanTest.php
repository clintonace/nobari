<?php

use App\Jobs\ScanSavedCvJob;
use App\Livewire\Account\BackgroundForm;
use App\Livewire\TalentRegistration;
use App\Models\Candidate;
use App\Services\Account\CvReplacer;
use App\Services\Recruitment\Anonymiser;
use App\Settings\SiteSettings;
use App\Support\Talent\SavedCvScan;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

/*
| Phase 11 addition: a saved CV is scanned once and kept (SavedCvScan), for the
| copy panel beside the education and work experience forms: steps 4 and 5 of
| the Talent Network form and the dashboard's "Education & experience". Also:
| the form keeps its CV over a refresh, and step 3 offers "Submit and finish later".
*/

beforeEach(function () {
    Storage::fake('cvs');
    Storage::fake('cv_uploads');
    Storage::fake('cv_scans');
    Mail::fake();
    app()->setLocale('en');
});

/** Requests the fake CV scanner received. */
function scannerCalls(): int
{
    return collect(Http::recorded())->filter(fn (array $pair) => str_contains($pair[0]->url(), 'scanner.test'))->count();
}

/** A candidate with a saved CV file (40 random characters, as the form saves them). */
function candidateWithSavedCv(array $attributes = []): Candidate
{
    $path = Str::random(40).'.pdf';
    Storage::disk('cvs')->put($path, cvPdf());

    return accountCandidate($attributes + [
        'cv_path' => $path, 'cv_original_name' => 'cv.pdf', 'cv_mime' => 'application/pdf', 'cv_size' => 1024, 'cv_uploaded_at' => now(),
    ]);
}

/** The form with the CV scanned at the top of step 1 ("Scan my CV and copy"), at step 3. */
function scannedTalentForm(): Testable
{
    return Livewire::test(TalentRegistration::class)
        ->set('fillMethod', 'scanner')
        ->set('autofillFile', pdfUpload('ada-cv.pdf'))
        ->assertSet('scanState', 'done')
        ->set(array_merge(talentAnswers(1), talentAnswers(2), ['consentTalentPool' => true]))
        ->set('step', 3);
}

describe('submitting the form', function () {
    it('keeps the scan made in the form, without scanning again', function () {
        fakeScanner();

        scannedTalentForm()->call('submit')->assertHasNoErrors()->assertSet('step', 4);

        $candidate = Candidate::sole();
        $scan = SavedCvScan::for($candidate->cv_path);

        expect($scan->scanStatus()['stage'])->toBe('done')
            ->and(scannerCalls())->toBe(1);
        Storage::disk('cv_scans')->assertExists($scan->scanPagePath(1));
        Storage::disk('cv_uploads')->assertDirectoryEmpty('/');
    });

    it('scans a CV chosen on step 3 once, in the background', function () {
        fakeScanner();
        Queue::fake();

        filledTalentForm()->call('submit')->assertSet('step', 4);

        $path = Candidate::sole()->cv_path;

        Queue::assertPushed(ScanSavedCvJob::class, fn (ScanSavedCvJob $job) => $job->cvPath === $path);
        expect(SavedCvScan::for($path)->scanStatus()['stage'])->toBe('queued');
    });

    it('saves the scan when the job runs', function () {
        fakeScanner();

        filledTalentForm()->call('submit');

        $scan = SavedCvScan::for(Candidate::sole()->cv_path);

        expect($scan->scanStatus()['stage'])->toBe('done')
            ->and($scan->scanStatus()['result']['pages'][0])->not->toHaveKey('image');
        Storage::disk('cv_scans')->assertExists($scan->scanPagePath(1));
    });

    it('does not scan when the scanner is switched off', function () {
        fakeScanner();
        Queue::fake();
        app(SiteSettings::class)->fill(['cv_scanner_enabled' => false])->save();

        filledTalentForm()->call('submit');

        Queue::assertNotPushed(ScanSavedCvJob::class);
        expect(Storage::disk('cv_scans')->allFiles())->toBe([]);
    });
});

describe('the copy panel in the form', function () {
    it('stays beside the form on step 3', function () {
        fakeScanner();

        scannedTalentForm()->assertSeeHtml('id="talent-cv-panel"')->assertSeeHtml('data-split');
    });

    it('is beside the education and work experience steps, without the contact chips', function () {
        fakeScanner();

        scannedTalentForm()
            ->call('submit')
            ->assertSet('step', 4)
            ->assertSeeHtml('id="talent-cv-panel"')
            ->assertSee('Senior Data Engineer, Analytical Engines Ltd')
            ->assertDontSeeHtml('data-chip=')
            ->call('skip')
            ->assertSet('step', 5)
            ->assertSeeHtml('id="talent-cv-panel"');
    });

    it('shows it for any fill method once the saved CV is scanned', function () {
        fakeScanner();

        filledTalentForm()->call('submit')->assertSet('step', 4)->assertSeeHtml('id="talent-cv-panel"');
    });

    it('says the CV is being prepared, and checks back, while it is scanned', function () {
        fakeScanner();
        Queue::fake();

        filledTalentForm()
            ->call('submit')
            ->assertSee(__('talent.background.scan_pending'))
            ->assertSeeHtml('wire:poll')
            ->assertDontSeeHtml('id="talent-cv-panel"');
    });

    it('is not shown when the scanner is switched off', function () {
        fakeScanner();

        $form = scannedTalentForm()->call('submit');
        app(SiteSettings::class)->fill(['cv_scanner_enabled' => false])->save();

        $form->call('skip')->assertDontSeeHtml('id="talent-cv-panel"');
    });

    it('comes back after a page refresh on steps 1 and 2', function () {
        fakeScanner();

        $first = Livewire::test(TalentRegistration::class)
            ->set('fillMethod', 'scanner')
            ->set('autofillFile', pdfUpload('ada-cv.pdf'))
            ->assertSet('scanState', 'done');

        Livewire::test(TalentRegistration::class)
            ->assertSet('cvToken', $first->get('cvToken'))
            ->assertSet('scanState', 'done')
            ->set('fillMethod', 'scanner')
            ->assertSeeHtml('id="talent-cv-panel"');

        expect(scannerCalls())->toBe(1);
    });

    it('is forgotten when the CV is removed', function () {
        fakeScanner();

        Livewire::test(TalentRegistration::class)
            ->set('fillMethod', 'scanner')
            ->set('autofillFile', pdfUpload('ada-cv.pdf'))
            ->call('removeAutofillCv');

        Livewire::test(TalentRegistration::class)->assertSet('cvToken', null);
    });
});

describe('step 3', function () {
    it('says only steps 1 to 3 are needed to register', function () {
        Livewire::test(TalentRegistration::class)->assertSee(__('talent.register_note'));

        filledTalentForm()
            ->assertSee(__('talent.submit_continue'))
            ->assertSee(__('talent.submit_later'))
            ->call('submit')
            ->assertDontSee(__('talent.register_note'));
    });

    it('"Submit and finish later" registers and ends on the thank-you page', function () {
        filledTalentForm()
            ->call('submitAndFinish')
            ->assertHasNoErrors()
            ->assertRedirect(url(localizedPath('join_thanks', 'en')));

        expect(Candidate::count())->toBe(1)
            ->and(session()->has(TalentRegistration::REGISTERED_SESSION))->toBeFalse()
            ->and(session('talent.submitted'))->toBe('manual');
    });

    it('"Submit and finish later" checks the answers first', function () {
        filledTalentForm(['consentTalentPool' => false])
            ->call('submitAndFinish')
            ->assertHasErrors(['consentTalentPool'])
            ->assertNoRedirect();

        expect(Candidate::count())->toBe(0);
    });

    it('says on the thank-you page that the rest can be added later', function () {
        $this->useLocale('en')->get(localizedPath('join_thanks', 'en'))->assertSee(__('talent.thanks.later'));
    });
});

describe('the dashboard', function () {
    it('scans the current CV once when the page first opens', function () {
        fakeScanner();
        Queue::fake();
        $candidate = candidateWithSavedCv();

        Livewire::actingAs($candidate, 'candidate')->test(BackgroundForm::class)->assertSee(__('account.background.scan_pending'));
        Livewire::actingAs($candidate, 'candidate')->test(BackgroundForm::class);

        Queue::assertPushed(ScanSavedCvJob::class, 1);
    });

    it('shows the saved scan beside the form without scanning again', function () {
        fakeScanner();
        $candidate = candidateWithSavedCv();

        Livewire::actingAs($candidate, 'candidate')->test(BackgroundForm::class)->assertSeeHtml('id="talent-cv-panel"');
        Livewire::actingAs($candidate, 'candidate')->test(BackgroundForm::class)
            ->assertSeeHtml('id="talent-cv-panel"')
            ->assertSee('Senior Data Engineer, Analytical Engines Ltd')
            ->assertSee(__('account.background.scan_ready'))
            ->assertDontSeeHtml('data-chip=');

        expect(scannerCalls())->toBe(1);
    });

    it('offers "Try again" when the CV could not be scanned', function () {
        config(['services.cv_scanner.url' => 'http://scanner.test']);
        Http::preventStrayRequests();
        Http::fakeSequence('scanner.test/scan')
            ->push(['error' => 'unreadable', 'message' => 'Refused'], 422)
            ->push(sampleScan());
        $candidate = candidateWithSavedCv();

        $page = Livewire::actingAs($candidate, 'candidate')->test(BackgroundForm::class)
            ->assertSee(__('account.background.scan_failed'))
            ->assertSee(__('talent.scanner.try_again'));

        $page->call('rescan')->assertSeeHtml('id="talent-cv-panel"');
    });

    it('shows nothing about a CV when there is none', function () {
        fakeScanner();
        Queue::fake();

        Livewire::actingAs(accountCandidate(), 'candidate')->test(BackgroundForm::class)
            ->assertDontSeeHtml('id="talent-cv-panel"')
            ->assertDontSee(__('account.background.scan_pending'));

        Queue::assertNothingPushed();
    });

    it('only ever shows the logged-in candidate\'s own CV', function () {
        fakeScanner();
        $bob = candidateWithSavedCv(['email' => 'bob@example.com']);
        SavedCvScan::queue($bob->cv_path);
        $ada = accountCandidate(['email' => 'ada@example.com']);

        Livewire::actingAs($ada, 'candidate')->test(BackgroundForm::class)->assertDontSeeHtml('id="talent-cv-panel"');
    });

    it('scans a new CV uploaded on the dashboard', function () {
        fakeScanner();
        Queue::fake();
        $candidate = candidateWithSavedCv();

        app(CvReplacer::class)->replace($candidate, pdfUpload('new-cv.pdf'));

        Queue::assertPushed(ScanSavedCvJob::class, fn (ScanSavedCvJob $job) => $job->cvPath === $candidate->fresh()->cv_path);
    });
});

describe('the page images', function () {
    it('are served only through a signed link', function () {
        fakeScanner();
        $candidate = candidateWithSavedCv();
        SavedCvScan::queue($candidate->cv_path);
        $scan = SavedCvScan::for($candidate->cv_path);

        $this->get($scan->scanPageUrl(1))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png')
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow');

        $this->get("/talent/cv-scan/saved/{$scan->key}/1")->assertForbidden();
        $this->get(URL::temporarySignedRoute('talent.cv-scan.saved-page', now()->addHour(), ['key' => Str::random(40), 'page' => 1], absolute: false))->assertNotFound();
    });
});

describe('deleting', function () {
    it('removes the scan with the CV when a profile is anonymised', function () {
        fakeScanner();
        $candidate = candidateWithSavedCv();
        SavedCvScan::queue($candidate->cv_path);

        app(Anonymiser::class)->anonymise($candidate, 'erasure_request');

        expect(Storage::disk('cv_scans')->allFiles())->toBe([]);
    });

    it('removes the scan with the CV when a profile is deleted', function () {
        fakeScanner();
        $candidate = candidateWithSavedCv();
        SavedCvScan::queue($candidate->cv_path);

        $candidate->delete();

        expect(Storage::disk('cv_scans')->allFiles())->toBe([]);
    });

    it('prunes scans whose CV is gone', function () {
        fakeScanner();
        $kept = candidateWithSavedCv(['email' => 'kept@example.com']);
        $gone = candidateWithSavedCv(['email' => 'gone@example.com']);
        SavedCvScan::queue($kept->cv_path);
        SavedCvScan::queue($gone->cv_path);
        Storage::disk('cvs')->delete($gone->cv_path);

        $this->artisan('cv:prune-scans')->assertSuccessful();

        expect(SavedCvScan::for($kept->cv_path)->scanStatus())->not->toBe([])
            ->and(SavedCvScan::for($gone->cv_path)->scanStatus())->toBe([]);
    });
});
