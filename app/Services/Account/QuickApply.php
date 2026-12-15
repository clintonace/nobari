<?php

namespace App\Services\Account;

use App\Mail\CandidateAcknowledgementMail;
use App\Mail\RecruiterAlertMail;
use App\Models\Application;
use App\Models\Candidate;
use App\Models\JobRole;
use App\Services\EmailOutbox;
use App\Settings\SiteSettings;
use App\Support\ContactTopic;
use App\Support\Locales;
use App\Support\Talent\ApplicationStatus;
use App\Support\Talent\ConsentType;
use Illuminate\Support\Facades\DB;

/**
 * Quick apply (Phase 11): a logged-in candidate applies for an open role with
 * the profile and CV they have saved, in one step.
 *
 * Records the application consent (as the Talent Network form does), adds the
 * application as "Received" (the email is confirmed), and sends the same two
 * emails as a confirmed form: the acknowledgement to the candidate and the
 * alert to the recruitment team. One application per role: applying again
 * changes nothing.
 */
class QuickApply
{
    public function __construct(
        private EmailOutbox $outbox,
        private SiteSettings $settings,
    ) {}

    /** Whether $candidate can quick-apply for $role now. */
    public static function canApply(Candidate $candidate, JobRole $role): bool
    {
        return $role->isOpen()
            && filled($candidate->cv_path)
            && ! self::hasApplied($candidate, $role);
    }

    public static function hasApplied(Candidate $candidate, JobRole $role): bool
    {
        return $candidate->applications()->where('job_role_id', $role->getKey())->exists();
    }

    /** @return Application|null the new application, or null when nothing was done */
    public function apply(Candidate $candidate, JobRole $role, string $locale): ?Application
    {
        $locale = in_array($locale, Locales::all(), true) ? $locale : Locales::source();

        $application = DB::transaction(function () use ($candidate, $role, $locale) {
            // One at a time per candidate, so a double click cannot add two.
            Candidate::query()->whereKey($candidate->getKey())->lockForUpdate()->first();

            if (! self::canApply($candidate, $role)) {
                return null;
            }

            $type = ConsentType::Application;
            $now = now();

            $candidate->consents()->create([
                'type' => $type,
                'job_role_id' => $role->getKey(),
                'wording_version' => (string) config('talent.consent.version'),
                'locale' => $locale,
                'granted_at' => $now,
                'expires_at' => $now->copy()->addMonthsNoOverflow($type->months()),
            ]);

            $application = $candidate->applications()->create([
                'job_role_id' => $role->getKey(),
                'role_title' => (string) $role->translated('title', Locales::source()),
                'status' => ApplicationStatus::Received,
                'applied_at' => $now,
            ]);

            activity('recruitment')
                ->performedOn($candidate)
                ->causedBy($candidate)
                ->withProperties(['role' => $application->role_title])
                ->event('quick_applied')
                ->log('quick_applied');

            return $application;
        });

        if ($application !== null) {
            $this->outbox->queue(new CandidateAcknowledgementMail($candidate), $candidate->email, $candidate->preferred_locale ?: $locale, $candidate);
            $this->outbox->queue(
                new RecruiterAlertMail($candidate),
                $this->settings->routingEmailFor(ContactTopic::TalentNetwork),
                Locales::source(),
                $candidate,
            );
        }

        return $application;
    }
}
