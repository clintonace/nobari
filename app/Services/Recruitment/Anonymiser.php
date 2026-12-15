<?php

namespace App\Services\Recruitment;

use App\Models\Candidate;
use App\Models\User;
use App\Support\Talent\ApplicationStatus;
use App\Support\Talent\CandidateStatus;
use App\Support\Talent\SavedCvScan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Removes the personal data of a candidate whose consent has ended, keeping an
 * empty shell for the numbers (country, field, level, applications and their
 * statuses, consent records).
 *
 * Removed: name, email, phone, city, job title, preferred role, links,
 * statement, where they came from, the CV files and their text, held changes,
 * skills, tags, internal notes, and the recipient of their email log entries.
 * Phase 11: also the CV history, the dashboard password and authenticator
 * app, the German level and job alerts (the candidate can no longer log in).
 *
 * `talent:anonymise-expired` (daily) does this for every candidate in
 * expired(): no consent still running (all ended or withdrawn) and no
 * selection in progress (Under review to Interview), which is left to finish.
 */
class Anonymiser
{
    public const NAME = 'Anonymised';

    /** @return Builder<Candidate> */
    public static function expired(): Builder
    {
        return Candidate::query()
            ->whereNull('anonymised_at')
            ->whereHas('consents')
            ->whereDoesntHave('consents', fn (Builder $query) => $query->active())
            ->whereDoesntHave('applications', fn (Builder $query) => $query->whereIn(
                'status',
                collect(ApplicationStatus::cases())->filter->isInProgress()->map->value->all(),
            ));
    }

    public function anonymise(Candidate $candidate, string $reason = 'consent_expired', ?User $by = null): void
    {
        if ($candidate->isAnonymised()) {
            return;
        }

        $files = $candidate->cvPaths();

        DB::transaction(function () use ($candidate, $reason, $by) {
            $candidate->notes()->delete();
            $candidate->tags()->detach();
            $candidate->skills()->detach();
            $candidate->cvVersions()->delete();
            $candidate->educations()->delete(); // Phase 11 addition
            $candidate->experiences()->delete();
            $candidate->messages()->delete(); // Phase 11 addition: the dashboard inbox
            $candidate->emailLogs()->update(['recipient' => 'anonymised', 'subject' => null, 'error' => null]);

            // Not through the model's activity log options: the log gets one entry below.
            activity()->withoutLogs(fn () => $candidate->forceFill([
                'name' => self::NAME,
                'email' => 'anonymised-'.$candidate->getKey().'@anonymised.invalid',
                'phone' => '',
                'city' => '',
                'job_title' => '',
                'preferred_role' => null,
                'linkedin_url' => null,
                'portfolio_url' => null,
                'statement' => null,
                'source' => null,
                'pending_update' => null,
                'cv_path' => null,
                'cv_original_name' => null,
                'cv_mime' => null,
                'cv_size' => null,
                'cv_uploaded_at' => null,
                'cv_text' => null,
                'cv_indexed_at' => null,
                'password' => null,
                'remember_token' => null,
                'password_set_at' => null,
                'two_factor_secret' => null,
                'two_factor_recovery_codes' => null,
                'two_factor_confirmed_at' => null,
                'german_level' => null,
                'job_alerts' => false,
                'job_alerts_at' => null,
                'status' => CandidateStatus::Anonymised,
                'anonymised_at' => now(),
            ])->saveQuietly());

            activity('recruitment')
                ->performedOn($candidate)
                ->causedBy($by)
                ->withProperties(['reason' => $reason])
                ->event('anonymised')
                ->log('anonymised');
        });

        // Files last: if the database change had failed they would still be needed.
        $disk = Storage::disk(config('talent.cv.disk'));

        foreach ($files as $path) {
            $disk->delete($path);
            SavedCvScan::forgetPath($path); // Phase 11 addition
        }
    }
}
