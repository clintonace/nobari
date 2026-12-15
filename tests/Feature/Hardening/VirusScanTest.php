<?php

use App\Jobs\ParseCvJob;
use App\Jobs\ScanCvJob;
use App\Jobs\ScanStoredCvJob;
use App\Livewire\TalentRegistration;
use App\Models\Candidate;
use App\Services\Security\ClamAv;
use App\Services\Security\VirusScanUnavailable;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;

/*
| Virus scanning of CV uploads (Phase 10): App\Rules\VirusFree when a CV is
| chosen, App\Jobs\ScanStoredCvJob after it is saved. ClamAV is faked here
| (fakeClamAv in tests/Pest.php); the last tests talk to a real clamd when
| the clamav container is running.
*/

/** A candidate whose CV is current.pdf on the private disk. */
function storedCandidate(array $attributes = []): Candidate
{
    Storage::disk(config('talent.cv.disk'))->put('current.pdf', cvPdf());

    return Candidate::factory()->create(array_merge([
        'cv_path' => 'current.pdf',
        'cv_original_name' => 'my-cv.pdf',
        'cv_mime' => 'application/pdf',
        'cv_size' => 1234,
        'cv_text' => 'Ada Lovelace',
    ], $attributes));
}

beforeEach(function () {
    Storage::fake(config('talent.cv.disk'));
    Storage::fake('cv_uploads');
});

describe('when a CV is chosen', function () {
    it('refuses an infected CV on step 3, in the visitor\'s language', function (string $locale) {
        fakeClamAv('Win.Test.EICAR_HDB-1');
        app()->setLocale($locale);

        filledTalentForm()
            ->call('submit')
            ->assertHasErrors('cv')
            ->assertSee(__('talent.errors.cv_virus', [], $locale))
            ->assertDontSee('EICAR');

        expect(Candidate::query()->count())->toBe(0);
    })->with('locales');

    it('refuses an infected CV for autofill before anything reads it', function () {
        Queue::fake();
        fakeClamAv('Win.Test.EICAR_HDB-1');

        Livewire::test(TalentRegistration::class)
            ->set('autofillFile', pdfUpload())
            ->assertHasErrors(['autofillFile'])
            ->assertSee(__('talent.errors.cv_virus'))
            ->assertSet('cvToken', null);

        Queue::assertNotPushed(ParseCvJob::class);
        Queue::assertNotPushed(ScanCvJob::class);
        expect(Storage::disk('cv_uploads')->allFiles())->toBe([]);
    });

    it('accepts a clean CV', function () {
        $clamAv = fakeClamAv();

        filledTalentForm()->call('submit')->assertHasNoErrors()->assertSet('step', 4);

        expect($clamAv->scans)->toBeGreaterThan(0)
            ->and(Candidate::query()->first()->cv_path)->not->toBeNull();
    });

    it('accepts the CV while ClamAV is down, and scans it again later', function () {
        Queue::fake();
        fakeClamAv(down: true);

        filledTalentForm()->call('submit')->assertHasNoErrors()->assertSet('step', 4);

        $candidate = Candidate::query()->first();
        Queue::assertPushed(ScanStoredCvJob::class, fn (ScanStoredCvJob $job) => $job->candidateId === $candidate->id && $job->path === $candidate->cv_path);
    });

    it('refuses the CV while ClamAV is down when a scan is required', function () {
        config(['services.clamav.required' => true]);
        fakeClamAv(down: true);

        filledTalentForm()
            ->call('submit')
            ->assertHasErrors('cv')
            ->assertSee(__('talent.errors.cv_unchecked'));
    });

    it('does not scan or queue anything when ClamAV is not set up', function () {
        Queue::fake();
        config(['services.clamav.host' => null]);

        filledTalentForm()->call('submit')->assertHasNoErrors()->assertSet('step', 4);

        Queue::assertNotPushed(ScanStoredCvJob::class);
    });
});

describe('the stored CV', function () {
    it('is deleted and taken off the profile when infected', function () {
        $candidate = storedCandidate();
        fakeClamAv('Win.Test.EICAR_HDB-1');

        (new ScanStoredCvJob($candidate->id, 'current.pdf'))->handle(app(ClamAv::class));

        $candidate->refresh();
        expect($candidate->cv_path)->toBeNull()
            ->and($candidate->cv_original_name)->toBeNull()
            ->and($candidate->cv_text)->toBeNull()
            ->and(Storage::disk(config('talent.cv.disk'))->exists('current.pdf'))->toBeFalse();

        $entry = Activity::query()->where('event', 'cv_infected')->sole();
        expect($entry->subject_id)->toBe($candidate->id)
            ->and($entry->properties->get('virus'))->toBe('Win.Test.EICAR_HDB-1')
            ->and(__('admin.candidates.activity.events.cv_infected'))->toBe('CV removed: virus found');
    });

    it('drops an infected CV from changes waiting for confirmation, keeping the current one', function () {
        Storage::disk(config('talent.cv.disk'))->put('new.pdf', 'infected');
        $candidate = storedCandidate(['pending_update' => ['cv' => ['path' => 'new.pdf', 'original_name' => 'new.pdf', 'mime' => 'application/pdf', 'size' => 8]]]);
        fakeClamAv('Win.Test.EICAR_HDB-1');

        (new ScanStoredCvJob($candidate->id, 'new.pdf'))->handle(app(ClamAv::class));

        $candidate->refresh();
        expect($candidate->cv_path)->toBe('current.pdf')
            ->and($candidate->pending_update['cv'])->toEqual(['path' => 'current.pdf', 'original_name' => 'my-cv.pdf', 'mime' => 'application/pdf', 'size' => 1234])
            ->and(Storage::disk(config('talent.cv.disk'))->exists('new.pdf'))->toBeFalse()
            ->and(Storage::disk(config('talent.cv.disk'))->exists('current.pdf'))->toBeTrue();
    });

    it('leaves a clean CV alone', function () {
        $candidate = storedCandidate();
        fakeClamAv();

        (new ScanStoredCvJob($candidate->id, 'current.pdf'))->handle(app(ClamAv::class));

        expect($candidate->fresh()->cv_path)->toBe('current.pdf')
            ->and(Activity::query()->where('event', 'cv_infected')->exists())->toBeFalse();
    });

    it('tries again in 5 minutes while ClamAV is down, for about an hour', function () {
        $candidate = storedCandidate();
        fakeClamAv(down: true);

        $job = (new ScanStoredCvJob($candidate->id, 'current.pdf'))->withFakeQueueInteractions();
        $job->handle(app(ClamAv::class));

        $job->assertReleased(300);
        expect($job->tries)->toBe(12)
            ->and($candidate->fresh()->cv_path)->toBe('current.pdf');
    });

    it('does nothing when the CV was replaced or the candidate deleted', function () {
        $candidate = storedCandidate();
        $clamAv = fakeClamAv('Win.Test.EICAR_HDB-1');

        (new ScanStoredCvJob($candidate->id, 'older.pdf'))->handle($clamAv);
        (new ScanStoredCvJob($candidate->id + 1, 'current.pdf'))->handle($clamAv);

        expect($clamAv->scans)->toBe(0)
            ->and($candidate->fresh()->cv_path)->toBe('current.pdf');
    });
});

describe('the ClamAV connection', function () {
    it('is off without CLAMAV_HOST and says so instead of passing files', function () {
        config(['services.clamav.host' => null]);

        expect(app(ClamAv::class)->enabled())->toBeFalse()
            ->and(fn () => app(ClamAv::class)->scan(__FILE__))->toThrow(VirusScanUnavailable::class);
    });

    it('reports an unreachable clamd as unavailable, not as clean', function () {
        config(['services.clamav.host' => '127.0.0.1', 'services.clamav.port' => 1]);

        expect(app(ClamAv::class)->ping())->toBeFalse()
            ->and(fn () => app(ClamAv::class)->scan(__FILE__))->toThrow(VirusScanUnavailable::class);
    });

    // The EICAR test string: harmless, but every virus scanner reports it.
    // Built at run time so this file itself is not flagged.
    $eicar = fn () => implode('', ['X5O!P%@AP[4\\PZX54(P^)7CC)7}$', 'EICAR-STANDARD-ANTIVIRUS-TEST-FILE!$H+H*']);
    $realClamAv = function (): ?ClamAv {
        config(['services.clamav.host' => 'clamav', 'services.clamav.port' => 3310]);
        $clamAv = new ClamAv;

        return $clamAv->ping() ? $clamAv : null;
    };

    it('finds the EICAR test file with the real ClamAV', function () use ($eicar, $realClamAv) {
        $clamAv = $realClamAv();

        if ($clamAv === null) {
            $this->markTestSkipped('The clamav container is not running.');
        }

        $file = tempnam(sys_get_temp_dir(), 'eicar');
        file_put_contents($file, $eicar());

        try {
            expect($clamAv->scan($file))->toMatch('/eicar/i'); // e.g. Eicar-Test-Signature
        } finally {
            unlink($file);
        }
    });

    it('passes a clean PDF with the real ClamAV', function () use ($realClamAv) {
        $clamAv = $realClamAv();

        if ($clamAv === null) {
            $this->markTestSkipped('The clamav container is not running.');
        }

        expect($clamAv->scan(base_path('tests/fixtures/sample-cv.pdf')))->toBeNull();
    });
});
