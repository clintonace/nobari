<?php

namespace App\Jobs;

use App\Models\Candidate;
use App\Services\Cv\CvReadFailed;
use App\Services\Cv\CvTextExtractor;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/**
 * Reads a candidate's CV into candidates.cv_text, for the full-text search in
 * the admin. Dispatched after every new CV (Candidate model) and by
 * `php artisan candidates:index-cvs` for older ones.
 *
 * A scanned or unreadable CV leaves cv_text empty (cv_indexed_at is still set,
 * so the backfill does not try it again). The log gets the reason, never CV text.
 */
class IndexCvTextJob implements ShouldQueue
{
    use Queueable;

    public int $timeout = 60;

    public int $tries = 2;

    public function __construct(public int $candidateId) {}

    public function handle(CvTextExtractor $extractor): void
    {
        $candidate = Candidate::query()->find($this->candidateId);

        if ($candidate === null || $candidate->isAnonymised()) {
            return;
        }

        $text = null;

        if ($candidate->cv_path) {
            $disk = Storage::disk(config('talent.cv.disk'));

            try {
                if (! $disk->exists($candidate->cv_path)) {
                    throw new CvReadFailed(CvReadFailed::UNREADABLE, 'CV file missing');
                }

                $text = mb_substr(
                    $extractor->extract($disk->path($candidate->cv_path)),
                    0,
                    (int) config('talent.recruitment.search_characters'),
                );
            } catch (CvReadFailed $exception) {
                Log::info('CV not indexed for search', ['candidate' => $candidate->getKey(), 'reason' => $exception->reason]);
            }
        }

        // Not a change anyone made: no events, no activity log entry.
        $candidate->forceFill(['cv_text' => $text, 'cv_indexed_at' => now()])->saveQuietly();
    }
}
