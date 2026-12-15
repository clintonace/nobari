<?php

namespace App\Services\Account;

use App\Jobs\ScanStoredCvJob;
use App\Models\Candidate;
use App\Services\Security\ClamAv;
use App\Support\Talent\SavedCvScan;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * A new CV from the candidate dashboard (Phase 11).
 *
 * The new file goes to the private "cvs" disk under a random name and becomes
 * the current CV (the one recruiters download); the old one is kept as a
 * version (CandidateCv). The CV's text is read again for the search
 * (Candidate::booted) and, with ClamAV on, the stored file is scanned again
 * (ScanStoredCvJob), as after the Talent Network form. Phase 11 addition:
 * it is also scanned once for the copy panel (SavedCvScan).
 */
class CvReplacer
{
    public function __construct(private ClamAv $clamAv) {}

    /** @param  UploadedFile  $file  a validated PDF (see App\Livewire\Account\CvManager) */
    public function replace(Candidate $candidate, UploadedFile $file): void
    {
        $disk = Storage::disk(config('talent.cv.disk'));
        $path = Str::random(40).'.pdf';

        $disk->putFileAs('', $file, $path);

        try {
            DB::transaction(function () use ($candidate, $file, $path) {
                $candidate->archiveCurrentCv();

                $candidate->forceFill([
                    'cv_path' => $path,
                    'cv_original_name' => Str::limit(basename((string) $file->getClientOriginalName()), 180, ''),
                    'cv_mime' => (string) $file->getMimeType(),
                    'cv_size' => (int) $file->getSize(),
                    'cv_uploaded_at' => now(),
                    'cv_text' => null,
                    'cv_indexed_at' => null,
                ])->save();

                activity('recruitment')
                    ->performedOn($candidate)
                    ->causedBy($candidate)
                    ->withProperties(['file' => $candidate->cv_original_name])
                    ->event('cv_replaced')
                    ->log('cv_replaced');
            });
        } catch (\Throwable $exception) {
            $disk->delete($path);

            throw $exception;
        }

        if ($this->clamAv->enabled()) {
            ScanStoredCvJob::dispatch($candidate->getKey(), $path);
        }

        // Phase 11 addition: scan the new CV once for the copy panel.
        SavedCvScan::queue($path);
    }
}
