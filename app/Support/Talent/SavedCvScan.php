<?php

namespace App\Support\Talent;

use App\Jobs\ScanSavedCvJob;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Throwable;

/**
 * The scan of a saved CV (Phase 11 addition), for the copy panel beside the
 * education and work experience forms: steps 4 and 5 of the Talent Network
 * form and the dashboard's "Education & experience".
 *
 * Made once per CV file and reused, so a CV is never scanned twice:
 * - a CV scanned in the form ("Scan my CV and copy", or AI with the scanner
 *   on) keeps that scan when it is submitted (adopt());
 * - any other saved CV is scanned in the background (queue(), ScanSavedCvJob):
 *   after the form, after a new CV on the dashboard, or when the dashboard
 *   page opens for a CV saved before this existed.
 *
 * It lives on the private "cv_scans" disk, in a folder named after the CV
 * file on the "cvs" disk (40 random characters):
 *   {key}/scan.json       stage queued → scanning → done (result) or failed (error)
 *   {key}/pages/{n}.png   the page images, served by a signed route
 *
 * Deleted with its CV (forgetPath(), called wherever a CV file is deleted),
 * and by the daily `cv:prune-scans` for any folder whose CV is gone.
 */
final class SavedCvScan implements ScannedCv
{
    public const QUEUED = 'queued';

    private const CV_PATH = '/^([A-Za-z0-9]{40})\.pdf$/';

    private function __construct(public readonly string $key) {}

    /** The scan for a CV file on the "cvs" disk, or null for a path that is not one. */
    public static function for(?string $cvPath): ?self
    {
        return $cvPath !== null && preg_match(self::CV_PATH, $cvPath, $match) ? new self($match[1]) : null;
    }

    /** The scan behind a page link's key, or null when there is none. */
    public static function find(string $key): ?self
    {
        return preg_match('/^[A-Za-z0-9]{40}$/', $key) && self::disk()->exists("{$key}/scan.json") ? new self($key) : null;
    }

    public static function disk(): Filesystem
    {
        return Storage::disk(config('talent.scanner.saved.disk'));
    }

    /** The CV file this scan belongs to, on the "cvs" disk. */
    public function cvPath(): string
    {
        return "{$this->key}.pdf";
    }

    /* ------------------------------------------------------------------
     | Making the scan
     * ------------------------------------------------------------------ */

    /**
     * Keeps the scan made in the Talent Network form for the CV it was made
     * of, before that upload's folder is deleted. Only a finished scan.
     */
    public function adopt(TemporaryCv $upload): bool
    {
        $status = $upload->scanStatus();

        if (($status['stage'] ?? null) !== TemporaryCv::DONE || CvScan::for($upload) === null) {
            return false;
        }

        $from = TemporaryCv::disk();

        foreach ((array) $status['result']['pages'] as $page) {
            $number = (int) $page['number'];

            if (! $from->exists($upload->scanPagePath($number))) {
                return false;
            }

            $this->storeScanPage($number, (string) $from->get($upload->scanPagePath($number)));
        }

        $this->updateScan(['stage' => TemporaryCv::DONE, 'result' => $status['result']]);

        return true;
    }

    /**
     * Scans the saved CV in the background, unless it has a scan or one is on
     * its way, or the scanner is off. Returns whether a scan was queued.
     */
    public static function queue(?string $cvPath): bool
    {
        $scan = self::for($cvPath);

        if ($scan === null || ! CvTools::scannerAvailable() || $scan->scanStatus() !== []) {
            return false;
        }

        $scan->updateScan(['stage' => self::QUEUED]);
        ScanSavedCvJob::dispatch($scan->cvPath());

        return true;
    }

    /** Scans again after a failed scan ("Try again" on the dashboard). */
    public function rescan(): bool
    {
        if (($this->scanStatus()['stage'] ?? null) !== TemporaryCv::FAILED) {
            return false;
        }

        $this->forget();

        return self::queue($this->cvPath());
    }

    /* ------------------------------------------------------------------
     | Reading it
     * ------------------------------------------------------------------ */

    public function scanStatus(): array
    {
        try {
            $status = json_decode((string) self::disk()->get("{$this->key}/scan.json"), true);
        } catch (Throwable) {
            return [];
        }

        return is_array($status) && is_string($status['stage'] ?? null) ? $status : [];
    }

    /** Queued or being scanned, and not stuck (the queue may be down). */
    public function pending(): bool
    {
        $status = $this->scanStatus();

        return in_array($status['stage'] ?? null, [self::QUEUED, TemporaryCv::SCANNING], true)
            && now()->getTimestamp() - (int) ($status['updated_at'] ?? 0) < (int) config('talent.scanner.saved.give_up_seconds');
    }

    /** Failed, or stuck for longer than give_up_seconds. */
    public function failed(): bool
    {
        $stage = $this->scanStatus()['stage'] ?? null;

        return $stage === TemporaryCv::FAILED || ($stage !== null && $stage !== TemporaryCv::DONE && ! $this->pending());
    }

    /** @param  array<string, mixed>  $status  replaces the scan status */
    public function updateScan(array $status): void
    {
        self::disk()->put("{$this->key}/scan.json", json_encode($status + ['updated_at' => now()->getTimestamp()], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE));
    }

    public function scanPagePath(int $number): string
    {
        return "{$this->key}/pages/{$number}.png";
    }

    public function storeScanPage(int $number, string $png): void
    {
        self::disk()->put($this->scanPagePath($number), $png);
    }

    /**
     * A signed link to a page image, relative so it works behind any host
     * name. It ends at the end of the next hour and stays the same until
     * then, so the browser keeps the image cached between renders.
     */
    public function scanPageUrl(int $number): string
    {
        return URL::temporarySignedRoute(
            'talent.cv-scan.saved-page',
            Carbon::now()->startOfHour()->addHours(2),
            ['key' => $this->key, 'page' => $number],
            absolute: false,
        );
    }

    /* ------------------------------------------------------------------
     | Deleting it
     * ------------------------------------------------------------------ */

    public function forget(): void
    {
        self::disk()->deleteDirectory($this->key);
    }

    /** Deletes the scan of a CV file that is being deleted. */
    public static function forgetPath(?string $cvPath): void
    {
        self::for($cvPath)?->forget();
    }

    /** Deletes scans whose CV file no longer exists. Returns how many. */
    public static function prune(): int
    {
        $cvs = Storage::disk(config('talent.cv.disk'));
        $deleted = 0;

        foreach (self::disk()->directories() as $folder) {
            if (! preg_match('/^[A-Za-z0-9]{40}$/', $folder) || ! $cvs->exists("{$folder}.pdf")) {
                self::disk()->deleteDirectory($folder);
                $deleted++;
            }
        }

        return $deleted;
    }
}
