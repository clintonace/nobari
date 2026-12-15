<?php

namespace App\Services\Recruitment;

use App\Models\Application;
use App\Models\Candidate;
use App\Models\CandidateCv;
use App\Models\CandidateEducation;
use App\Models\CandidateExperience;
use App\Models\CandidateMessage;
use App\Models\CandidateNote;
use App\Models\Consent;
use App\Models\EmailLog;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Spatie\Activitylog\Models\Activity;
use Symfony\Component\HttpFoundation\StreamedResponse;
use ZipArchive;

/**
 * Everything we hold about one candidate, for a data access request: a ZIP
 * with candidate.json (profile, skills, tags, consents, applications and their
 * status history, emails sent, optionally the internal notes) and the CV file(s).
 *
 * The ZIP is built in the system's temporary folder, sent, and deleted: it is
 * never kept on the server. Each export is written to the activity log.
 *
 * Phase 11: also the account (German level, job alerts, login dates) and the
 * CV history with its files; and "Download my data" on the candidate
 * dashboard uses it too (then $by is the candidate, without internal notes).
 */
class CandidateDataExport
{
    public const FORMAT = 1;

    public function download(Candidate $candidate, User|Candidate $by, bool $withNotes = true): StreamedResponse
    {
        $path = $this->build($candidate, $withNotes);

        activity('recruitment')
            ->performedOn($candidate)
            ->causedBy($by)
            ->withProperties(['notes' => $withNotes])
            ->event('exported')
            ->log('exported');

        return response()->streamDownload(function () use ($path) {
            try {
                readfile($path);
            } finally {
                @unlink($path);
            }
        }, $this->fileName($candidate), ['Content-Type' => 'application/zip']);
    }

    public function fileName(Candidate $candidate): string
    {
        return 'candidate-'.$candidate->getKey().'-'.now()->format('Y-m-d').'.zip';
    }

    /** Builds the ZIP and returns its (temporary) path. */
    public function build(Candidate $candidate, bool $withNotes = true): string
    {
        $path = tempnam(sys_get_temp_dir(), 'candidate-export-');
        $zip = new ZipArchive;

        if ($path === false || $zip->open($path, ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Could not create the export file.');
        }

        $files = $this->cvFiles($candidate);
        $data = $this->data($candidate, $withNotes);
        $data['cv']['files'] = array_keys($files);

        $zip->addFromString('candidate.json', json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));

        foreach ($files as $name => $contents) {
            $zip->addFromString($name, $contents);
        }

        $zip->close();

        return $path;
    }

    /** @return array<string, mixed> */
    public function data(Candidate $candidate, bool $withNotes = true): array
    {
        $candidate->loadMissing(['skills', 'tags', 'consents.jobRole', 'applications.reviewer', 'emailLogs', 'cvVersions', 'educations', 'experiences']);

        $data = [
            'format' => self::FORMAT,
            'exported_at' => self::date(now()),
            'profile' => [
                'id' => $candidate->getKey(),
                'name' => $candidate->name,
                'email' => $candidate->email,
                'phone' => $candidate->phone,
                'country' => $candidate->country,
                'city' => $candidate->city,
                'field' => $candidate->discipline?->value,
                'job_title' => $candidate->job_title,
                'experience_level' => $candidate->experience_level?->value,
                'preferred_role' => $candidate->preferred_role,
                'linkedin_url' => $candidate->linkedin_url,
                'portfolio_url' => $candidate->portfolio_url,
                'availability' => $candidate->availability?->value,
                'work_arrangement' => $candidate->work_arrangement?->value,
                'statement' => $candidate->statement,
                'language' => $candidate->preferred_locale,
                'source' => $candidate->source,
                'status' => $candidate->status->value,
                'email_confirmed_at' => self::date($candidate->email_verified_at),
                'cv_autofill_used' => (bool) $candidate->autofill_used,
                'form_fill_method' => $candidate->fill_method?->value,
                'german_level' => $candidate->german_level?->value,
                'created_at' => self::date($candidate->created_at),
                'updated_at' => self::date($candidate->updated_at),
            ],
            'account' => [
                'password_set_at' => self::date($candidate->password_set_at),
                'two_factor_enabled' => $candidate->two_factor_confirmed_at !== null,
                'last_login_at' => self::date($candidate->last_login_at),
                'job_alerts' => (bool) $candidate->job_alerts,
                'job_alerts_since' => self::date($candidate->job_alerts_at),
            ],
            'skills' => $candidate->skills->pluck('name')->values()->all(),
            'tags' => $candidate->tags->pluck('name')->values()->all(),
            // Phase 11 addition: steps 4 and 5 of the form / the dashboard.
            'education' => $candidate->educations->values()->map(fn (CandidateEducation $education) => [
                'qualification' => $education->qualification,
                'field_of_study' => $education->field_of_study,
                'institution' => $education->institution,
                'country' => $education->country,
                'start_year' => $education->start_year,
                'end_year' => $education->end_year,
            ])->all(),
            'work_experience' => $candidate->experiences->values()->map(fn (CandidateExperience $experience) => [
                'job_title' => $experience->job_title,
                'employer' => $experience->employer,
                'location' => $experience->location,
                'started_on' => $experience->started_on?->format('Y-m'),
                'ended_on' => $experience->ended_on?->format('Y-m'),
                'is_current' => (bool) $experience->is_current,
                'description' => $experience->description,
            ])->all(),
            'cv' => [
                'original_name' => $candidate->cv_original_name,
                'type' => $candidate->cv_mime,
                'size' => $candidate->cv_size,
                'uploaded_at' => self::date($candidate->cv_uploaded_at),
                'previous_versions' => $candidate->cvVersions->values()->map(fn (CandidateCv $version) => [
                    'original_name' => $version->original_name,
                    'type' => $version->mime,
                    'size' => $version->size,
                    'uploaded_at' => self::date($version->uploaded_at),
                    'replaced_at' => self::date($version->replaced_at),
                ])->all(),
            ],
            'changes_waiting_for_confirmation' => filled($candidate->pending_update)
                ? collect($candidate->pending_update)->except('cv')->all()
                : null,
            'consents' => $candidate->consents->sortBy('granted_at')->values()->map(fn (Consent $consent) => [
                'type' => $consent->type->value,
                'role' => $consent->jobRole?->translated('title', 'en'),
                'wording_version' => $consent->wording_version,
                'language' => $consent->locale,
                'granted_at' => self::date($consent->granted_at),
                'expires_at' => self::date($consent->expires_at),
                'withdrawn_at' => self::date($consent->withdrawn_at),
            ])->all(),
            'applications' => $candidate->applications->sortBy('applied_at')->values()->map(fn (Application $application) => [
                'role' => $application->is_general ? null : $application->role_title,
                'talent_network' => $application->is_general,
                'status' => $application->status->value,
                'applied_at' => self::date($application->applied_at),
                'status_changed_at' => self::date($application->status_changed_at),
                'reviewer' => $application->reviewer?->name,
                'history' => $this->history($application),
            ])->all(),
            'emails' => $candidate->emailLogs->sortBy('id')->values()->map(fn (EmailLog $log) => [
                'email' => $log->template,
                'subject' => $log->subject,
                'to' => $log->recipient,
                'language' => $log->locale,
                'status' => $log->status->value,
                'queued_at' => self::date($log->created_at),
                'sent_at' => self::date($log->sent_at),
            ])->all(),
            // Phase 11 addition: the dashboard inbox.
            'inbox' => $candidate->messages()->reorder()->oldest('id')->get()->map(fn (CandidateMessage $message) => [
                'subject' => $message->subject,
                'received_at' => self::date($message->created_at),
                'read_at' => self::date($message->read_at),
            ])->all(),
        ];

        if ($withNotes) {
            $data['internal_notes'] = $candidate->notes()->with('author')->get()->map(fn (CandidateNote $note) => [
                'written_at' => self::date($note->created_at),
                'author' => $note->author?->name,
                'note' => $note->body,
            ])->all();
        }

        return $data;
    }

    /** @return list<array{status: string, at: string|null}> */
    private function history(Application $application): array
    {
        return Activity::query()
            ->where('subject_type', Application::class)
            ->where('subject_id', $application->getKey())
            ->oldest('id')
            ->get()
            ->filter(fn (Activity $activity) => isset($activity->properties['attributes']['status']))
            ->map(fn (Activity $activity) => [
                'status' => (string) $activity->properties['attributes']['status'],
                'at' => self::date($activity->created_at),
            ])
            ->values()
            ->all();
    }

    /**
     * The CV file, one held with unconfirmed changes and the earlier versions
     * (Phase 11), by their name in the ZIP.
     *
     * @return array<string, string>
     */
    private function cvFiles(Candidate $candidate): array
    {
        $disk = Storage::disk(config('talent.cv.disk'));
        $files = [];

        $sources = [
            'cv' => [$candidate->cv_path, $candidate->cv_original_name],
            'cv-waiting-for-confirmation' => [
                $candidate->pending_update['cv']['path'] ?? null,
                $candidate->pending_update['cv']['original_name'] ?? null,
            ],
        ];

        foreach ($candidate->cvVersions()->get() as $number => $version) {
            $sources['cv-previous-'.($number + 1)] = [$version->path, $version->original_name];
        }

        foreach ($sources as $prefix => [$path, $originalName]) {
            if (blank($path) || ! $disk->exists($path)) {
                continue;
            }

            $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
            $base = Str::slug(pathinfo((string) $originalName, PATHINFO_FILENAME)) ?: 'cv';
            $files["{$prefix}/{$base}.{$extension}"] = $disk->get($path);
        }

        return $files;
    }

    private static function date(?Carbon $date): ?string
    {
        return $date?->toIso8601String();
    }
}
