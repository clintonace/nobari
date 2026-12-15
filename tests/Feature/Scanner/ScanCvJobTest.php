<?php

use App\Jobs\ParseCvJob;
use App\Jobs\ScanCvJob;
use App\Services\Cv\CvScanner;
use App\Support\Talent\CvScan;
use App\Support\Talent\TemporaryCv;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;

/*
| ScanCvJob (Phase 9): scans an upload and keeps the result in its private
| temporary folder, which is deleted after 24 hours like the upload itself.
*/

beforeEach(function () {
    Storage::fake('cv_uploads');
});

function uploadedCv(): TemporaryCv
{
    return TemporaryCv::store(pdfUpload('ada-cv.pdf'));
}

function runScan(TemporaryCv $cv, bool $thenParse = false): void
{
    (new ScanCvJob($cv->token, $thenParse))->handle(app(CvScanner::class));
}

it('keeps the scan and the page images in the upload folder', function () {
    fakeScanner();
    $cv = uploadedCv();

    runScan($cv);

    $status = $cv->scanStatus();
    expect($status['stage'])->toBe(TemporaryCv::DONE)
        ->and($status['result']['pages'][0])->not->toHaveKey('image')
        ->and($status['result']['pages'][0]['blocks'])->toHaveCount(9)
        ->and($status['result']['detected']['linkedin'])->toBe('https://www.linkedin.com/in/ada-lovelace-demo')
        ->and(Storage::disk('cv_uploads')->get("{$cv->token}/pages/1.png"))->toBe(tinyPng())
        ->and(Storage::disk('cv_uploads')->allFiles())->toEqualCanonicalizing([
            "{$cv->token}/cv.pdf", "{$cv->token}/upload.json", "{$cv->token}/status.json",
            "{$cv->token}/scan.json", "{$cv->token}/pages/1.png",
        ]);
});

it('notes why a scan failed', function () {
    fakeScanner(422, 'password_protected');
    $cv = uploadedCv();

    runScan($cv);

    expect($cv->scanStatus())->toMatchArray(['stage' => TemporaryCv::FAILED, 'error' => 'password_protected'])
        ->and(Storage::disk('cv_uploads')->exists("{$cv->token}/pages"))->toBeFalse();
});

it('does nothing when the upload is gone', function () {
    fakeScanner();
    $cv = uploadedCv();
    $cv->delete();

    runScan($cv);

    Http::assertNothingSent();
    expect(Storage::disk('cv_uploads')->allFiles())->toBe([]);
});

it('hands over to AI autofill afterwards, also when the scan failed', function (Closure $scanner) {
    $scanner();
    Queue::fake();
    $cv = uploadedCv();

    runScan($cv, thenParse: true);

    Queue::assertPushed(ParseCvJob::class, fn (ParseCvJob $job) => $job->token === $cv->token);
})->with([
    'scan worked' => [fn () => fakeScanner()],
    'scanner down' => [fn () => scannerDown()],
]);

it('lets AI autofill carry on after a scan that timed out', function () {
    Queue::fake();
    $cv = uploadedCv();

    (new ScanCvJob($cv->token, thenParse: true))->failed(new RuntimeException('Timed out'));

    expect($cv->scanStatus()['stage'])->toBe(TemporaryCv::FAILED);
    Queue::assertPushed(ParseCvJob::class);
});

it('is deleted with the upload after 24 hours', function () {
    fakeScanner();
    $cv = uploadedCv();
    runScan($cv);

    $this->travel(25)->hours();
    TemporaryCv::prune((int) config('talent.autofill.keep_hours'));

    expect(Storage::disk('cv_uploads')->allFiles())->toBe([]);
});

it('gives Ollama the CV section by section, with links only found in the PDF', function () {
    $answer = sampleScan();
    $answer['detected']['linkedin'] = 'https://www.linkedin.com/in/only-a-link';
    fakeScanner($answer);
    $cv = uploadedCv();
    runScan($cv);

    expect(CvScan::for($cv)->sectionText())->toBe(implode("\n", [
        'Ada Lovelace',
        '',
        'ada.lovelace@example.com | +44 20 7946 0958',
        '',
        '## Profile',
        'Data engineer with eight years of experience building reliable pipelines and reporting for finance and logistics teams.',
        '',
        '## Experience',
        'Senior Data Engineer, Analytical Engines Ltd',
        '',
        '• Led a team of four engineers that moved 40 nightly jobs to Airflow.',
        '• Cut reporting costs by 30% with incremental dbt models.',
        '',
        '## Skills',
        'Python, SQL, dbt, Airflow, Power BI, Docker',
        '',
        '## Links',
        'https://www.linkedin.com/in/only-a-link',
        'https://github.com/ada-demo',
    ]));
});
