<?php

namespace App\Jobs;

use App\Models\Candidate;
use App\Services\Security\ClamAv;
use App\Services\Security\VirusScanUnavailable;
use App\Support\Talent\SavedCvScan;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/**
 * Scans a candidate's stored CV with ClamAV (Phase 10), queued after every
 * Talent Network submission that saved a CV.
 *
 * The upload was scanned when it was chosen (App\Rules\VirusFree); this
 * catches the files accepted while ClamAV was down, and runs with the newest
 * signatures. While ClamAV cannot be reached it tries again, every 5 minutes
 * for about an hour.
 *
 * An infected CV is deleted from the private disk and taken off the profile
 * (or off the changes waiting for confirmation, which then keep the current
 * CV). Phase 11: a CV replaced on the dashboard gives way to the version it
 * replaced; an infected version is removed from the history. The activity
 * log records it for the recruitment team.
 */
class ScanStoredCvJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 12;

    public int $timeout = 90;

    public function __construct(
        public int $candidateId,
        public string $path,
    ) {}

    public function backoff(): int
    {
        return 300;
    }

    public function handle(ClamAv $clamAv): void
    {
        $candidate = Candidate::query()->find($this->candidateId);
        $disk = Storage::disk(config('talent.cv.disk'));

        if ($candidate === null || ! in_array($this->path, $candidate->cvPaths(), true) || ! $disk->exists($this->path)) {
            return; // replaced or deleted since
        }

        if (! $clamAv->enabled()) {
            return;
        }

        try {
            $virus = $clamAv->scan($disk->path($this->path));
        } catch (VirusScanUnavailable $exception) {
            Log::warning('Stored CV not scanned yet: ClamAV unavailable.', ['candidate' => $candidate->getKey(), 'error' => $exception->getMessage()]);
            $this->release($this->backoff());

            return;
        }

        if ($virus === null) {
            return;
        }

        $this->remove($candidate, $virus);
        $disk->delete($this->path);
        SavedCvScan::forgetPath($this->path); // Phase 11 addition

        Log::warning('Infected CV removed.', ['candidate' => $candidate->getKey(), 'virus' => $virus]);
    }

    private function remove(Candidate $candidate, string $virus): void
    {
        // Phase 11: a version in the CV history is simply dropped.
        $candidate->cvVersions()->where('path', $this->path)->delete();

        if ($candidate->cv_path === $this->path) {
            // Phase 11: a CV replaced on the dashboard: the one it replaced comes back.
            $previous = $candidate->cvVersions()->first();

            $candidate->forceFill([
                'cv_path' => $previous?->path,
                'cv_original_name' => $previous?->original_name,
                'cv_mime' => $previous?->mime,
                'cv_size' => $previous?->size,
                'cv_uploaded_at' => $previous?->uploaded_at,
                'cv_text' => null,
                'cv_indexed_at' => null,
            ]);

            $previous?->delete();
        }

        $pending = $candidate->pending_update;

        if (($pending['cv']['path'] ?? null) === $this->path) {
            // Confirming the changes then keeps the CV the profile has now.
            $pending['cv'] = [
                'path' => $candidate->cv_path,
                'original_name' => $candidate->cv_original_name,
                'mime' => $candidate->cv_mime,
                'size' => $candidate->cv_size,
            ];
            $candidate->pending_update = $pending;
        }

        // One clear entry in the activity log instead of a plain "Changed".
        activity()->withoutLogs(fn () => $candidate->save());

        activity()
            ->performedOn($candidate)
            ->withProperties(['virus' => $virus])
            ->event('cv_infected')
            ->log('cv_infected');
    }
}
