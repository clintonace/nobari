<?php

namespace App\Jobs;

use App\Services\Cv\CvScanFailed;
use App\Services\Cv\CvScanner;
use App\Support\Talent\CvTools;
use App\Support\Talent\SavedCvScan;
use App\Support\Talent\TemporaryCv;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Scans a saved CV once (Phase 11 addition) for the copy panel beside the
 * education and work experience forms, and keeps the result
 * (App\Support\Talent\SavedCvScan). Queued by SavedCvScan::queue().
 *
 * Nobody waits on the page for it, so a scanner that cannot be reached is
 * tried again a few times. The log gets the reason for a failure, never CV
 * content.
 */
class ScanSavedCvJob implements ShouldQueue
{
    use Queueable;

    public int $timeout = 120;

    public int $tries = 3;

    public function __construct(public string $cvPath) {}

    public function backoff(): int
    {
        return 60;
    }

    public function handle(CvScanner $scanner): void
    {
        $scan = SavedCvScan::for($this->cvPath);
        $cvs = Storage::disk(config('talent.cv.disk'));

        // The CV was deleted in the meantime, or the scan is already there.
        if ($scan === null || ! $cvs->exists($this->cvPath) || ($scan->scanStatus()['stage'] ?? null) === TemporaryCv::DONE) {
            if ($scan !== null && ! $cvs->exists($this->cvPath)) {
                $scan->forget();
            }

            return;
        }

        if (! CvTools::scannerAvailable()) {
            $scan->updateScan(['stage' => TemporaryCv::FAILED, 'error' => 'failed']);

            return;
        }

        $scan->updateScan(['stage' => TemporaryCv::SCANNING]);

        try {
            $result = $scanner->scan($cvs->path($this->cvPath));
        } catch (CvScanFailed $exception) {
            if (in_array($exception->reason, [CvScanFailed::PASSWORD, CvScanFailed::UNREADABLE, CvScanFailed::DISABLED], true) || $this->attempts() >= $this->tries) {
                $scan->updateScan(['stage' => TemporaryCv::FAILED, 'error' => $exception->reason]);

                return;
            }

            Log::warning('Saved CV not scanned yet: '.$exception->getMessage(), ['reason' => $exception->reason]);
            $scan->updateScan(['stage' => SavedCvScan::QUEUED]);
            $this->release($this->backoff());

            return;
        }

        // Deleted while the scanner was working: keep nothing.
        if (! $cvs->exists($this->cvPath)) {
            $scan->forget();

            return;
        }

        foreach ($result['pages'] as $index => $page) {
            $scan->storeScanPage((int) $page['number'], $page['image']);
            unset($result['pages'][$index]['image']);
        }

        $scan->updateScan(['stage' => TemporaryCv::DONE, 'result' => $result]);
    }

    public function failed(?Throwable $exception): void
    {
        SavedCvScan::for($this->cvPath)?->updateScan(['stage' => TemporaryCv::FAILED, 'error' => 'failed']);
    }
}
