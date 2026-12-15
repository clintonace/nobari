<?php

use App\Services\Cv\CvScanFailed;
use App\Services\Cv\CvScanner;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

/*
| The connection to the CV scanner container (Phase 9). The scanner is faked.
*/

function scannedSample(): array
{
    $path = tempnam(sys_get_temp_dir(), 'cv');
    file_put_contents($path, cvPdf());

    try {
        return app(CvScanner::class)->scan($path);
    } finally {
        unlink($path);
    }
}

function scanFailure(): string
{
    try {
        scannedSample();
    } catch (CvScanFailed $exception) {
        return $exception->reason;
    }

    return 'no failure';
}

it('sends the PDF as the multipart field "file" with the configured timeout', function () {
    config(['services.cv_scanner.url' => 'http://scanner.test/', 'services.cv_scanner.timeout' => 30]);
    Http::preventStrayRequests();
    $options = [];
    Http::fake(function (Request $request, array $sent) use (&$options) {
        $options = $sent;

        return Http::response(sampleScan());
    });

    scannedSample();

    Http::assertSent(fn (Request $request) => $request->url() === 'http://scanner.test/scan'
        && $request->method() === 'POST'
        && $request->isMultipart()
        && $request->hasFile('file', cvPdf(), 'cv.pdf'));
    expect($options['timeout'])->toBe(30)
        ->and($options['connect_timeout'])->toBe(3);
});

it('never sends the original file name', function () {
    fakeScanner();

    scannedSample();

    Http::assertSent(fn (Request $request) => $request->hasFile('file', null, 'cv.pdf'));
});

it('returns pages with the image decoded, blocks and the contacts found', function () {
    fakeScanner();

    $scan = scannedSample();

    expect($scan['method'])->toBe('text')
        ->and($scan['pages'])->toHaveCount(1)
        ->and($scan['pages'][0]['image'])->toBe(tinyPng())
        ->and($scan['pages'][0]['blocks'])->toHaveCount(9)
        ->and($scan['pages'][0]['blocks'][3])->toBe([
            'id' => 'p1-b4',
            'text' => 'Data engineer with eight years of experience building reliable pipelines and reporting for finance and logistics teams.',
            'bbox' => [0.09, 0.19, 0.6, 0.21],
            'kind' => 'text',
            'section' => 'Profile',
        ])
        ->and($scan['detected'])->toBe([
            'emails' => ['ada.lovelace@example.com'],
            'phones' => ['+44 20 7946 0958'],
            'urls' => ['https://github.com/ada-demo'],
            'linkedin' => 'https://www.linkedin.com/in/ada-lovelace-demo',
        ]);
});

it('drops blocks and contacts that do not fit', function () {
    $answer = sampleScan();
    $answer['pages'][0]['blocks'] = [
        ['id' => 'ok', 'text' => 'Fine', 'bbox' => [0.1, 0.1, 0.2, 0.2], 'kind' => 'odd', 'section' => ''],
        ['id' => 'empty', 'text' => '   ', 'bbox' => [0.1, 0.1, 0.2, 0.2], 'kind' => 'text', 'section' => null],
        ['id' => 'flat', 'text' => 'No height', 'bbox' => [0.1, 0.2, 0.2, 0.2], 'kind' => 'text', 'section' => null],
        ['id' => 'short', 'text' => 'Three numbers', 'bbox' => [0.1, 0.2, 0.3], 'kind' => 'text', 'section' => null],
        ['id' => 'outside', 'text' => 'Off the page', 'bbox' => [-0.5, 0.9, 1.7, 1.2], 'kind' => 'list', 'section' => 'Skills'],
        'not a block',
    ];
    $answer['detected'] = ['emails' => ['not-an-email', 'ada@example.com'], 'phones' => ['call me'], 'urls' => ['javascript:alert(1)'], 'linkedin' => 'https://evil.example/in/ada'];
    fakeScanner($answer);

    $scan = scannedSample();

    expect($scan['pages'][0]['blocks'])->toBe([
        ['id' => 'ok', 'text' => 'Fine', 'bbox' => [0.1, 0.1, 0.2, 0.2], 'kind' => 'text', 'section' => null],
        ['id' => 'outside', 'text' => 'Off the page', 'bbox' => [0.0, 0.9, 1.0, 1.0], 'kind' => 'list', 'section' => 'Skills'],
    ])->and($scan['detected'])->toBe(['emails' => ['ada@example.com'], 'phones' => [], 'urls' => [], 'linkedin' => null]);
});

it('says why a scan failed', function (Closure $scanner, string $reason) {
    $scanner();

    expect(scanFailure())->toBe($reason);
})->with([
    'password-protected PDF' => [fn () => fakeScanner(422, 'password_protected'), CvScanFailed::PASSWORD],
    'not a PDF' => [fn () => fakeScanner(422, 'not_pdf'), CvScanFailed::UNREADABLE],
    'broken PDF' => [fn () => fakeScanner(422, 'unreadable'), CvScanFailed::UNREADABLE],
    'server error' => [fn () => fakeScanner(500), CvScanFailed::ERROR],
    'scanner down' => [fn () => scannerDown(), CvScanFailed::UNREACHABLE],
    'no pages' => [fn () => fakeScanner(sampleScan(['pages' => []])), CvScanFailed::INVALID],
    'page without a PNG' => [fn () => fakeScanner(sampleScan(['pages' => [['number' => 1, 'blocks' => [], 'image_png_base64' => base64_encode('GIF89a')]]])), CvScanFailed::INVALID],
    'no scanner set up' => [fn () => config(['services.cv_scanner.url' => null]), CvScanFailed::DISABLED],
]);
