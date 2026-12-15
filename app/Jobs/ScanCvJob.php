<?php

namespace App\Jobs;

use App\Services\Cv\CvScanFailed;
use App\Services\Cv\CvScanner;
use App\Support\Talent\TemporaryCv;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Scans a CV uploaded at the top of the Talent Network form (Phase 9) with the
 * CV scanner and keeps the result in the upload's private folder:
 *
 *   {token}/scan.json      stage scanning → done (result: blocks, contacts) or failed (error)
 *   {token}/pages/{n}.png  the page images, served by a signed route
 *
 * Both go with the folder: moved on Submit, or deleted after 24 hours.
 *
 * With $thenParse (AI autofill) ParseCvJob runs next, whatever happened, and
 * reads the scanner's section text when the scan worked. One try only: the
 * visitor is waiting. The log gets the reason for a failure, never CV content.
 */
class ScanCvJob implements ShouldQueue
{
    use Queueable;

    public int $timeout = 90;

    public int $tries = 1;

    public bool $failOnTimeout = true;

    public function __construct(public string $token, public bool $thenParse = false) {}

    public function handle(CvScanner $scanner): void
    {
        $cv = TemporaryCv::find($this->token);

        // Submitted (moved) or deleted in the meantime: nothing to do.
        if ($cv === null) {
            return;
        }

        $cv->updateScan(['stage' => TemporaryCv::SCANNING]);

        try {
            $result = $scanner->scan($cv->localPath());
            $this->store($result);
        } catch (CvScanFailed $exception) {
            if (! in_array($exception->reason, [CvScanFailed::DISABLED, CvScanFailed::PASSWORD, CvScanFailed::UNREADABLE], true)) {
                Log::warning('CV scanner: '.$exception->getMessage(), ['reason' => $exception->reason]);
            }

            TemporaryCv::find($this->token)?->updateScan(['stage' => TemporaryCv::FAILED, 'error' => $exception->reason]);
        } catch (Throwable $exception) {
            report($exception);
            TemporaryCv::find($this->token)?->updateScan(['stage' => TemporaryCv::FAILED, 'error' => 'crashed']);
        }

        $this->parseNext();
    }

    /** Timeout: tell the form, so it stops waiting, and let autofill carry on. */
    public function failed(?Throwable $exception): void
    {
        TemporaryCv::find($this->token)?->updateScan(['stage' => TemporaryCv::FAILED, 'error' => 'crashed']);

        $this->parseNext();
    }

    /** @param  array<string, mixed>  $result  CvScanner::scan() output */
    private function store(array $result): void
    {
        // The form may have been submitted while the scanner was working.
        $cv = TemporaryCv::find($this->token);

        if ($cv === null) {
            return;
        }

        foreach ($result['pages'] as $index => $page) {
            $cv->storeScanPage($page['number'], $page['image']);
            unset($result['pages'][$index]['image']);
        }

        $cv->updateScan(['stage' => TemporaryCv::DONE, 'result' => $result]);
    }

    private function parseNext(): void
    {
        if ($this->thenParse) {
            ParseCvJob::dispatch($this->token);
        }
    }
}
