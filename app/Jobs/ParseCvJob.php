<?php

namespace App\Jobs;

use App\Services\Cv\CvParseFailed;
use App\Services\Cv\CvParser;
use App\Services\Cv\CvReadFailed;
use App\Services\Cv\CvTextExtractor;
use App\Support\Talent\CvScan;
use App\Support\Talent\TemporaryCv;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Reads a CV uploaded for autofill and writes what it found to the upload's
 * status file (App\Support\Talent\TemporaryCv), which the form checks every
 * two seconds:
 *
 *   queued → reading (text out of the PDF)
 *          → analysing (Ollama; email, phone and LinkedIn are already
 *            available from the text at this point)
 *          → done (fields) or failed (error, plus those contact details).
 *
 * When the CV scanner scanned the CV first (Phase 9, ScanCvJob), Ollama gets
 * the scanner's text instead: section by section in reading order, so two
 * columns are not mixed, and with OCR text for scanned CVs.
 *
 * One try only: the visitor is waiting, and the form gives up after 30 seconds.
 * The log gets the reason for a failure, never CV content.
 */
class ParseCvJob implements ShouldQueue
{
    use Queueable;

    public int $timeout = 60;

    public int $tries = 1;

    public bool $failOnTimeout = true;

    public function __construct(public string $token) {}

    public function handle(CvTextExtractor $extractor, CvParser $parser): void
    {
        $cv = TemporaryCv::find($this->token);

        // Submitted (moved) or deleted in the meantime: nothing to do.
        if ($cv === null) {
            return;
        }

        $cv->updateStatus(['stage' => TemporaryCv::READING]);

        try {
            $text = $this->scannedText($cv) ?? $extractor->extract($cv->localPath());
        } catch (CvReadFailed $exception) {
            $cv->updateStatus(['stage' => TemporaryCv::FAILED, 'error' => $exception->reason]);

            return;
        }

        $cv->updateStatus(['stage' => TemporaryCv::ANALYSING, 'contact' => CvParser::contactDetails($text)]);

        try {
            $fields = $parser->parse($text);
        } catch (CvParseFailed $exception) {
            if ($exception->reason !== CvParseFailed::DISABLED) {
                Log::warning('CV autofill: '.$exception->getMessage(), ['reason' => $exception->reason]);
            }

            TemporaryCv::find($this->token)?->updateStatus(['stage' => TemporaryCv::FAILED, 'error' => $exception->reason]);

            return;
        }

        // The form may have been submitted while Ollama was working.
        TemporaryCv::find($this->token)?->updateStatus(['stage' => TemporaryCv::DONE, 'fields' => $fields]);
    }

    /** The scanner's section text, when there is a scan with enough words in it. */
    private function scannedText(TemporaryCv $cv): ?string
    {
        $text = CvScan::for($cv)?->sectionText() ?? '';

        return preg_match_all('/\p{L}/u', $text) >= (int) config('talent.autofill.min_letters') ? $text : null;
    }

    /** Timeout or crash: tell the form, so it stops waiting. */
    public function failed(?Throwable $exception): void
    {
        TemporaryCv::find($this->token)?->updateStatus(['stage' => TemporaryCv::FAILED, 'error' => 'crashed']);
    }
}
