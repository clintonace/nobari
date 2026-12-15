<?php

namespace App\Services\Cv;

use App\Rules\PdfFile;
use Smalot\PdfParser\Config as PdfConfig;
use Smalot\PdfParser\Parser as PdfParser;
use Throwable;

/**
 * Plain text from a CV. PDF only (Phase 9), read with smalot/pdfparser.
 *
 * - A PDF with fewer than `talent.autofill.min_letters` letters is a scanned
 *   page or a picture: CvReadFailed::NO_TEXT, so the form asks the candidate
 *   to fill it in by hand. (There is no OCR.)
 * - Not a PDF (the file does not start with %PDF), broken or password-protected:
 *   CvReadFailed::UNREADABLE.
 * - The text is tidied (one space between words, at most one empty line).
 */
class CvTextExtractor
{
    /** @throws CvReadFailed */
    public function extract(string $path): string
    {
        if (! PdfFile::hasSignature($path)) {
            throw new CvReadFailed(CvReadFailed::UNREADABLE, 'Not a PDF file');
        }

        $text = self::tidy($this->fromPdf($path));

        if (self::letters($text) < (int) config('talent.autofill.min_letters')) {
            throw new CvReadFailed(CvReadFailed::NO_TEXT);
        }

        return $text;
    }

    /** Number of letters (any alphabet) in $text. */
    public static function letters(string $text): int
    {
        return (int) preg_match_all('/\p{L}/u', $text);
    }

    public static function tidy(string $text): string
    {
        if (! mb_check_encoding($text, 'UTF-8')) {
            $text = mb_convert_encoding($text, 'UTF-8', 'UTF-8, ISO-8859-1');
        }

        // Control characters out (keep line breaks and tabs), non-breaking and odd spaces to plain ones.
        $text = (string) preg_replace('/[^\P{C}\n\t]/u', '', str_replace(["\r\n", "\r"], "\n", $text));
        $text = (string) preg_replace('/[\t\x{00A0}\x{2000}-\x{200B}\x{202F}\x{205F}\x{3000}]+/u', ' ', $text);

        $lines = array_map(fn (string $line) => trim((string) preg_replace('/ {2,}/', ' ', $line)), explode("\n", $text));

        return trim((string) preg_replace("/\n{3,}/", "\n\n", implode("\n", $lines)));
    }

    private function fromPdf(string $path): string
    {
        try {
            $config = new PdfConfig;
            $config->setRetainImageContent(false);
            $config->setDecodeMemoryLimit(64 * 1024 * 1024);

            return (new PdfParser([], $config))->parseFile($path)->getText();
        } catch (Throwable $exception) {
            throw new CvReadFailed(CvReadFailed::UNREADABLE, 'PDF could not be read: '.class_basename($exception));
        }
    }
}
