<?php

namespace App\Support\Email;

/**
 * The editable emails. Each one has a fixed set of placeholders; the admin
 * form only accepts those, so a typo like {firstname} is caught on save.
 */
enum EmailTemplateKey: string
{
    case TalentVerificationNew = 'talent_verification_new';
    case TalentVerificationExisting = 'talent_verification_existing';
    case CandidateAcknowledgement = 'candidate_acknowledgement';
    case RecruiterAlert = 'recruiter_alert';

    // Recruitment (Phase 8): sent by staff from the board or the lists.
    case Shortlisted = 'shortlisted';
    case AssessmentInvitation = 'assessment_invitation';
    case InterviewInvitation = 'interview_invitation';
    case OutcomeSelected = 'outcome_selected';
    case OutcomeNotSelected = 'outcome_not_selected';
    case OutcomeTalentPool = 'outcome_talent_pool';

    // Sent by the daily consent check (Phase 8).
    case ConsentReminder = 'consent_reminder';

    // Candidate dashboard (Phase 11).
    case AccountPassword = 'account_password';
    case JobAlert = 'job_alert';

    public function label(): string
    {
        return __("admin.email_templates.keys.{$this->value}.label");
    }

    public function description(): string
    {
        return __("admin.email_templates.keys.{$this->value}.description");
    }

    /** @return list<string> Placeholder names (without braces) this email can use. */
    public function placeholders(): array
    {
        return match ($this) {
            self::TalentVerificationNew, self::TalentVerificationExisting => ['first_name', 'verify_link', 'link_days'],
            self::CandidateAcknowledgement => ['first_name', 'role_title'],
            self::RecruiterAlert => ['candidate_name', 'candidate_email', 'role_title', 'admin_link'],
            self::Shortlisted, self::AssessmentInvitation, self::InterviewInvitation,
            self::OutcomeSelected, self::OutcomeNotSelected, self::OutcomeTalentPool => ['first_name', 'role_title', 'message'],
            self::ConsentReminder => ['first_name', 'expiry_date', 'renew_link', 'months'],
            self::AccountPassword => ['first_name', 'password_link', 'link_minutes'],
            self::JobAlert => ['first_name', 'roles', 'alerts_link', 'unsubscribe_link'],
        };
    }

    /**
     * Copied into the candidate's dashboard inbox (Phase 11 addition): all the
     * emails to candidates except the sign-in ones (confirm address, set password).
     */
    public function showsInInbox(): bool
    {
        return ! in_array($this, [
            self::TalentVerificationNew, self::TalentVerificationExisting, self::RecruiterAlert, self::AccountPassword,
        ], true);
    }

    /** Sent to the recruitment team (in English) rather than to the candidate. */
    public function isForTeam(): bool
    {
        return $this === self::RecruiterAlert;
    }

    /**
     * The emails staff send to candidates themselves (board, lists, bulk).
     *
     * @return list<self>
     */
    public static function recruitment(): array
    {
        return [
            self::Shortlisted, self::AssessmentInvitation, self::InterviewInvitation,
            self::OutcomeSelected, self::OutcomeNotSelected, self::OutcomeTalentPool,
        ];
    }

    /**
     * Whether the email ends with a button. The recruitment emails without one
     * ask the candidate to reply instead; their button text is not used.
     */
    public function hasButton(): bool
    {
        return ! in_array($this, [
            self::Shortlisted, self::AssessmentInvitation, self::InterviewInvitation,
            self::OutcomeSelected, self::OutcomeNotSelected,
        ], true);
    }

    /**
     * Placeholders the text must keep: without {message} an invitation would
     * lose the date and place the recruiter typed.
     *
     * @return list<string>
     */
    public function requiredPlaceholders(): array
    {
        return $this->needsMessage() ? ['message'] : [];
    }

    /** The {message} is the whole point of the email (date, place, what to prepare). */
    public function needsMessage(): bool
    {
        return in_array($this, [self::AssessmentInvitation, self::InterviewInvitation], true);
    }

    /**
     * Example values for the "Send me a test" action in the admin.
     *
     * @return array<string, string>
     */
    public function sampleValues(): array
    {
        return array_intersect_key([
            'first_name' => 'Ada',
            'candidate_name' => 'Ada Lovelace',
            'candidate_email' => 'ada@example.com',
            'role_title' => 'Data Analyst',
            'verify_link' => url('/talent/verify/0?sample=1'),
            'link_days' => (string) config('talent.verification_days'),
            'admin_link' => url('/admin/candidates'),
            'message' => "Date: Tuesday, 12 January, 10:00 (Berlin time)\nWhere: online, https://example.com/meeting\nPlease have your ID ready.",
            'expiry_date' => '11 January 2027',
            'renew_link' => url('/talent/consent/0?sample=1'),
            'months' => (string) config('talent.consent.talent_pool_months'),
            'password_link' => url('/en/account/password/sample?email=ada%40example.com'),
            'link_minutes' => (string) config('auth.passwords.candidates.expire'),
            'roles' => "Data Analyst (Berlin, Germany)\n".url('/en/careers/data-analyst'),
            'alerts_link' => url('/en/account/job-alerts'),
            'unsubscribe_link' => url('/talent/job-alerts/0?sample=1'),
        ], array_flip($this->placeholders()));
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $key) => [$key->value => $key->label()])->all();
    }

    /** @return array<string, string> The recruitment emails, for a select. */
    public static function recruitmentOptions(): array
    {
        return collect(self::recruitment())->mapWithKeys(fn (self $key) => [$key->value => $key->label()])->all();
    }
}
