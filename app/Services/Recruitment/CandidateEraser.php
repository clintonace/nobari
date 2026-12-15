<?php

namespace App\Services\Recruitment;

use App\Models\Candidate;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Deletes a candidate for good (right to erasure): the profile, CV files
 * (also one held with unconfirmed changes), applications, consents, notes,
 * tags and email log entries.
 *
 * The activity log keeps one "deleted" entry: who, when, the record's number
 * and the reason staff gave; no personal data.
 *
 * Phase 11: also the CV history, and used by the candidate themselves
 * ("Delete my account" on the dashboard): then $by is null and the entry
 * says the candidate asked for it.
 */
class CandidateEraser
{
    public function delete(Candidate $candidate, ?User $by, ?string $reason = null): void
    {
        DB::transaction(function () use ($candidate, $by, $reason) {
            activity('recruitment')
                ->performedOn($candidate)
                ->causedBy($by)
                ->withProperties(array_filter([
                    'candidate' => $candidate->getKey(),
                    'reason' => filled($reason) ? mb_substr(trim($reason), 0, 500) : null,
                    'cv_files' => count($candidate->cvPaths()),
                    'by_candidate' => $by === null ? true : null,
                ], fn ($value) => $value !== null))
                ->event('erased')
                ->log('erased');

            // The model removes the CV files once the row is gone (Candidate::booted);
            // its own automatic "deleted" log entry would repeat the one above.
            activity()->withoutLogs(fn () => $candidate->delete());
        });
    }
}
