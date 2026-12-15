<?php

namespace App\Services;

use App\Jobs\ScanStoredCvJob;
use App\Mail\CandidateAcknowledgementMail;
use App\Mail\CandidateVerificationMail;
use App\Mail\RecruiterAlertMail;
use App\Models\Application;
use App\Models\Candidate;
use App\Models\JobRole;
use App\Models\Skill;
use App\Services\Security\ClamAv;
use App\Services\Talent\CandidateBackground;
use App\Settings\SiteSettings;
use App\Support\ContactTopic;
use App\Support\Locales;
use App\Support\Talent\ApplicationStatus;
use App\Support\Talent\CandidateStatus;
use App\Support\Talent\ConsentType;
use App\Support\Talent\FillMethod;
use App\Support\Talent\RegistrationOutcome;
use App\Support\Talent\SavedCvScan;
use App\Support\Talent\TemporaryCv;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Saves a Talent Network submission (the 3-step form) and sends the
 * "confirm your email" link.
 *
 * One profile per email address:
 * - new email: a Pending profile is created;
 * - email registered but not yet confirmed: that profile is updated;
 * - email of a confirmed profile: the submission is held in `pending_update`
 *   and applied only when the owner of the address clicks the emailed link,
 *   so nobody can overwrite someone else's profile by typing their email.
 *
 * Phase 11 addition: after the form, the person can add their education and
 * work experience (steps 4 and 5, saveBackground()). For a confirmed profile
 * those lists wait in `pending_update` too, for the same reason.
 *
 * Either way the email tells the person what happened. All emails go through
 * App\Services\EmailOutbox (queued, and written to the email log). The page after the form
 * says the same thing for everyone ("check your inbox"), so the form never
 * reveals whether an address is registered.
 */
class TalentRegistrar
{
    /**
     * @param  array{
     *     role: ?string, name: string, email: string, phone: string, country: string, city: string,
     *     preferred_locale: string, discipline: string, job_title: string, experience_level: string,
     *     skills: list<string>, preferred_role: ?string, work_arrangement: string, availability: string,
     *     linkedin_url: ?string, portfolio_url: ?string, statement: ?string,
     *     consent_application: bool, consent_talent_pool: bool,
     *     autofill_used?: bool, fields_edited_count?: int, fill_method?: string
     * }  $data  validated form data (phone already in E.164)
     * @param  UploadedFile|TemporaryCv  $cv  a CV chosen on step 3, or the one uploaded for autofill (moved, not copied)
     * @param  array<string, string>  $source  UTM parameters
     */
    public function register(array $data, UploadedFile|TemporaryCv $cv, array $source = []): RegistrationOutcome
    {
        return $this->registerCandidate($data, $cv, $source)[1];
    }

    /**
     * As register(), also returning the profile the submission went to and
     * the saved CV file (for the optional education and work experience
     * steps that follow, and their copy panel).
     *
     * @param  array<string, mixed>  $data  as for register()
     * @param  array<string, string>  $source
     * @return array{0: Candidate, 1: RegistrationOutcome, 2: string}
     */
    public function registerCandidate(array $data, UploadedFile|TemporaryCv $cv, array $source = []): array
    {
        $locale = in_array($data['preferred_locale'], Locales::all(), true) ? $data['preferred_locale'] : Locales::source();
        $role = filled($data['role']) ? JobRole::query()->where('slug', $data['role'])->first() : null;
        $payload = $this->payload($data, $this->storeCv($cv), $role, $locale);

        [$candidate, $outcome] = DB::transaction(function () use ($data, $payload, $source) {
            $candidate = Candidate::query()
                ->where('email', Candidate::normalizeEmail($data['email']))
                ->lockForUpdate()
                ->first();

            if ($candidate === null) {
                $candidate = new Candidate([
                    'email' => $data['email'],
                    'source' => $source ?: null,
                    'status' => CandidateStatus::Pending,
                ]);

                $this->apply($candidate, $payload);

                return [$candidate, RegistrationOutcome::Created];
            }

            if (! $candidate->isVerified()) {
                // Keep where they first came from; add it if it was missing.
                $candidate->source ??= $source ?: null;
                $this->apply($candidate, $payload);

                return [$candidate, RegistrationOutcome::Updated];
            }

            // A confirmed profile: hold the changes until the owner confirms them.
            $this->discardPendingCv($candidate);
            $candidate->pending_update = $payload;
            $candidate->save();

            return [$candidate, RegistrationOutcome::PendingConfirmation];
        });

        // Phase 10: scan the stored CV again with ClamAV (App\Jobs\ScanStoredCvJob).
        if ($this->clamAv->enabled()) {
            ScanStoredCvJob::dispatch($candidate->getKey(), $payload['cv']['path']);
        }

        // Phase 11 addition: the copy panel's scan of this CV, unless the form's scan was kept.
        SavedCvScan::queue($payload['cv']['path']);

        $this->outbox->queue(new CandidateVerificationMail($candidate, $outcome), $candidate->email, $locale, $candidate);

        return [$candidate, $outcome, $payload['cv']['path']];
    }

    public function __construct(
        private EmailOutbox $outbox,
        private SiteSettings $settings,
        private ClamAv $clamAv,
        private CandidateBackground $background,
    ) {}

    /**
     * Steps 4 and 5 (Phase 11 addition): the education or work experience
     * the person added right after submitting. It replaces that list.
     *
     * A new or unconfirmed profile gets it straight away. For a confirmed
     * profile it waits with the rest of the submission in `pending_update`
     * and is applied when the owner clicks the emailed link; if there is
     * nothing waiting any more (already confirmed), it is dropped.
     *
     * @param  'educations'|'experiences'  $kind
     * @param  list<array<string, mixed>>  $records  from CandidateBackground::educationRecords() or experienceRecords()
     */
    public function saveBackground(int $candidateId, RegistrationOutcome $outcome, string $kind, array $records): void
    {
        DB::transaction(function () use ($candidateId, $outcome, $kind, $records) {
            $candidate = Candidate::query()->lockForUpdate()->find($candidateId);

            if ($candidate === null || $candidate->isAnonymised()) {
                return;
            }

            if ($outcome !== RegistrationOutcome::PendingConfirmation) {
                $this->background->replace($candidate, $kind, $records);

                return;
            }

            if (blank($candidate->pending_update)) {
                return;
            }

            $pending = $candidate->pending_update;
            $pending['background'][$kind] = $records;
            $candidate->pending_update = $pending;
            $candidate->save();
        });
    }

    /**
     * The owner clicked the link: apply held changes, confirm the email and
     * activate the profile. A new or updated profile then gets the
     * acknowledgement email, and the recruitment team gets an alert.
     *
     * @return 'activated'|'updated'|'already'
     */
    /**
     * "Resend the email" on the thanks page: queues the confirmation email
     * again with a fresh link, if the submission still waits for one (a
     * profile not confirmed yet, or held changes to a confirmed one).
     * $submitted is how the submission went, which picks the email's text.
     * Returns whether an email was queued; the page shows the same message
     * either way, so it never reveals what the address holds.
     */
    public function resendVerification(Candidate $candidate, RegistrationOutcome $submitted): bool
    {
        if ($candidate->isAnonymised()) {
            return false;
        }

        $outcome = match (true) {
            ! $candidate->isVerified() => $submitted === RegistrationOutcome::Created ? $submitted : RegistrationOutcome::Updated,
            filled($candidate->pending_update) => RegistrationOutcome::PendingConfirmation,
            default => null,
        };

        if ($outcome === null) {
            return false;
        }

        $this->outbox->queue(new CandidateVerificationMail($candidate, $outcome), $candidate->email, $candidate->preferred_locale ?? Locales::source(), $candidate);

        return true;
    }

    public function confirm(Candidate $candidate): string
    {
        $status = $this->confirmInTransaction($candidate);

        if ($status !== 'already') {
            $candidate->refresh();

            $this->outbox->queue(new CandidateAcknowledgementMail($candidate), $candidate->email, $candidate->preferred_locale, $candidate);
            $this->outbox->queue(
                new RecruiterAlertMail($candidate),
                $this->settings->routingEmailFor(ContactTopic::TalentNetwork),
                Locales::source(),
                $candidate,
            );
        }

        return $status;
    }

    /** @return 'activated'|'updated'|'already' */
    private function confirmInTransaction(Candidate $candidate): string
    {
        return DB::transaction(function () use ($candidate) {
            $candidate = Candidate::query()->lockForUpdate()->findOrFail($candidate->getKey());
            $wasVerified = $candidate->isVerified();
            $hadPending = filled($candidate->pending_update);

            if (! $wasVerified) {
                $candidate->forceFill([
                    'email_verified_at' => now(),
                    'status' => CandidateStatus::Active,
                ])->save();

                $candidate->applications()
                    ->where('status', ApplicationStatus::New)
                    ->get()
                    ->each(fn (Application $application) => $application->update(['status' => ApplicationStatus::Received]));
            }

            if ($hadPending) {
                $payload = $candidate->pending_update;
                $candidate->pending_update = null;
                $this->apply($candidate, $payload);
            }

            return match (true) {
                ! $wasVerified => 'activated',
                $hadPending => 'updated',
                default => 'already',
            };
        });
    }

    /**
     * Everything one submission changes, kept together so it can be applied now
     * or later (after confirmation).
     *
     * @return array<string, mixed>
     */
    private function payload(array $data, array $cv, ?JobRole $role, string $locale): array
    {
        $now = now();
        $consents = [];

        if ($role && $data['consent_application']) {
            $consents[] = ['type' => ConsentType::Application->value, 'job_role_id' => $role->id];
        }

        if ($data['consent_talent_pool']) {
            $consents[] = ['type' => ConsentType::TalentPool->value, 'job_role_id' => null];
        }

        return [
            'attributes' => [
                'name' => $data['name'],
                'phone' => $data['phone'],
                'country' => $data['country'],
                'city' => $data['city'],
                'discipline' => $data['discipline'],
                'job_title' => $data['job_title'],
                'experience_level' => $data['experience_level'],
                'preferred_role' => $data['preferred_role'] ?: null,
                'linkedin_url' => $data['linkedin_url'] ?: null,
                'portfolio_url' => $data['portfolio_url'] ?: null,
                'availability' => $data['availability'],
                'work_arrangement' => $data['work_arrangement'],
                'statement' => $data['statement'] ?: null,
                'preferred_locale' => $locale,
                // CV autofill analytics (Phase 7): of the latest submission.
                'autofill_used' => (bool) ($data['autofill_used'] ?? false),
                'fields_edited_count' => min(65535, max(0, (int) ($data['fields_edited_count'] ?? 0))),
                // How the form was filled in (Phase 9): ai, scanner or manual.
                'fill_method' => FillMethod::tryFrom((string) ($data['fill_method'] ?? ''))?->value,
            ],
            'skills' => array_values($data['skills']),
            'cv' => $cv,
            'role_id' => $role?->id,
            'consents' => array_map(fn (array $consent) => $consent + [
                'wording_version' => (string) config('talent.consent.version'),
                'locale' => $locale,
                'granted_at' => $now->toIso8601String(),
            ], $consents),
            'submitted_at' => $now->toIso8601String(),
        ];
    }

    /** @param  array<string, mixed>  $payload */
    private function apply(Candidate $candidate, array $payload): void
    {
        $previousCv = $candidate->cv_path;

        // Phase 11: a confirmed profile keeps its replaced CV as a version
        // (recruiters see the history); an unconfirmed one does not.
        $keepPrevious = $candidate->exists
            && $candidate->isVerified()
            && $previousCv
            && $previousCv !== $payload['cv']['path']
            && $candidate->archiveCurrentCv() !== null;

        $candidate->fill($payload['attributes']);
        $candidate->forceFill([
            'cv_path' => $payload['cv']['path'],
            'cv_original_name' => $payload['cv']['original_name'],
            'cv_mime' => $payload['cv']['mime'],
            'cv_size' => $payload['cv']['size'],
            'cv_uploaded_at' => Carbon::parse($payload['submitted_at']),
        ]);
        $candidate->save();

        if (! $keepPrevious && $previousCv && $previousCv !== $candidate->cv_path) {
            Storage::disk(config('talent.cv.disk'))->delete($previousCv);
            SavedCvScan::forgetPath($previousCv); // Phase 11 addition
        }

        $candidate->skills()->sync(Skill::idsFor($payload['skills']));

        // Education and work experience held for a confirmed profile (steps 4 and 5).
        foreach ((array) ($payload['background'] ?? []) as $kind => $records) {
            if (in_array($kind, [CandidateBackground::EDUCATIONS, CandidateBackground::EXPERIENCES], true) && is_array($records)) {
                $this->background->replace($candidate, $kind, array_values($records));
            }
        }

        foreach ($payload['consents'] as $consent) {
            $type = ConsentType::from($consent['type']);
            $granted = Carbon::parse($consent['granted_at']);

            $candidate->consents()->create([
                'type' => $type,
                'job_role_id' => $consent['job_role_id'] && JobRole::query()->whereKey($consent['job_role_id'])->exists() ? $consent['job_role_id'] : null,
                'wording_version' => $consent['wording_version'],
                'locale' => $consent['locale'],
                'granted_at' => $granted,
                'expires_at' => $granted->copy()->addMonthsNoOverflow($type->months()),
            ]);
        }

        $role = $payload['role_id'] ? JobRole::query()->find($payload['role_id']) : null;

        if ($role) {
            $candidate->applications()->firstOrCreate(
                ['job_role_id' => $role->id],
                [
                    'role_title' => (string) $role->translated('title', Locales::source()),
                    'status' => $candidate->isVerified() ? ApplicationStatus::Received : ApplicationStatus::New,
                    'applied_at' => Carbon::parse($payload['submitted_at']),
                ],
            );
        } elseif (! $candidate->applications()->exists()) {
            // No role: a general Talent Network application, so they are on the board.
            Application::generalFor($candidate, Carbon::parse($payload['submitted_at']));
        }
    }

    /**
     * Stores the CV on the private disk under a random name. A CV uploaded for
     * autofill is moved there from its temporary folder.
     *
     * @return array{path: string, original_name: string, mime: string, size: int}
     */
    private function storeCv(UploadedFile|TemporaryCv $cv): array
    {
        if ($cv instanceof TemporaryCv) {
            $path = Str::random(40).'.'.$cv->extension();
            // Phase 11 addition: keep the form's scan of this CV (the upload folder goes).
            SavedCvScan::for($path)?->adopt($cv);
            $cv->moveTo(config('talent.cv.disk'), $path);

            return [
                'path' => $path,
                'original_name' => $cv->originalName(),
                'mime' => $cv->mime(),
                'size' => $cv->size(),
            ];
        }

        $path = Str::random(40).'.pdf';

        Storage::disk(config('talent.cv.disk'))->putFileAs('', $cv, $path);

        return [
            'path' => $path,
            'original_name' => Str::limit(basename((string) $cv->getClientOriginalName()), 180, ''),
            'mime' => (string) $cv->getMimeType(),
            'size' => (int) $cv->getSize(),
        ];
    }

    /** A newer submission replaces one still waiting for confirmation, CV included. */
    private function discardPendingCv(Candidate $candidate): void
    {
        $path = $candidate->pending_update['cv']['path'] ?? null;

        if ($path && $path !== $candidate->cv_path) {
            Storage::disk(config('talent.cv.disk'))->delete($path);
            SavedCvScan::forgetPath($path); // Phase 11 addition
        }
    }
}
