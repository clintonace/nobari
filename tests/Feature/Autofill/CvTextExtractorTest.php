<?php

use App\Services\Cv\CvReadFailed;
use App\Services\Cv\CvTextExtractor;

/*
| CvTextExtractor (Phase 7): plain text from a PDF CV, and a clear failure
| for scanned (image-only) PDFs and broken files. PDF only since Phase 9.
*/

function extractCv(string $bytes): string
{
    $path = tempnam(sys_get_temp_dir(), 'cv');
    file_put_contents($path, $bytes);

    try {
        return app(CvTextExtractor::class)->extract($path);
    } finally {
        @unlink($path);
    }
}

it('reads the text of a PDF', function () {
    $text = extractCv(cvPdf());

    expect($text)
        ->toContain('Ada Lovelace')
        ->toContain('ada.lovelace@example.com')
        ->toContain('+49 151 2345 6789')
        ->toContain('Skills: SQL, Power BI, Python, Excel');
});

it('keeps German letters in a PDF', function () {
    $text = extractCv(cvPdf(['Jürgen Müßig', 'Straße 1, 10115 Berlin', ...array_slice(sampleCvLines(), 3)]));

    expect($text)->toContain('Jürgen Müßig')->toContain('Straße 1');
});

it('treats a PDF without text as a scanned image', function () {
    expect(fn () => extractCv(cvPdf([])))
        ->toThrow(fn (CvReadFailed $exception) => expect($exception->reason)->toBe(CvReadFailed::NO_TEXT));
});

it('treats a PDF with only a few words as a scanned image', function () {
    expect(fn () => extractCv(cvPdf(['Curriculum Vitae', 'Page 1'])))
        ->toThrow(fn (CvReadFailed $exception) => expect($exception->reason)->toBe(CvReadFailed::NO_TEXT));
});

it('refuses broken files and anything that is not a PDF', function (string|Closure $bytes) {
    expect(fn () => extractCv(value($bytes)))
        ->toThrow(fn (CvReadFailed $exception) => expect($exception->reason)->toBe(CvReadFailed::UNREADABLE));
})->with([
    'plain text' => ['this is not a pdf'],
    'a cut-off PDF' => [fn () => substr(cvPdf(), 0, 120)],
    'a Word file' => [fn () => docxBytes()],
    'PDF text later in the file' => [fn () => 'junk'.cvPdf()],
]);

it('tidies the text', function () {
    expect(CvTextExtractor::tidy("  Ada\t\tLovelace  \r\n\r\n\r\n\r\nBerlin\u{00A0}Germany\x07 "))
        ->toBe("Ada Lovelace\n\nBerlin Germany");
});
