<?php

namespace App\Services\Recruitment;

use App\Mail\RecruitmentMail;
use App\Models\Application;
use App\Models\Candidate;
use App\Models\EmailLog;
use App\Services\EmailOutbox;
use App\Support\Email\EmailTemplateKey;

/**
 * Sends a recruitment email (from its template) to an application's candidate,
 * queued through the email log like every other email.
 *
 * Skipped (no email, null returned) for candidates who have not confirmed
 * their address or whose profile was anonymised. The invitations need a
 * {message}: without one there is nothing to invite to.
 */
class RecruitmentMailer
{
    /** Longest {message} staff can write. */
    public const MAX_MESSAGE = 2000;

    public function __construct(private readonly EmailOutbox $outbox) {}

    public static function canEmail(Candidate $candidate): bool
    {
        return $candidate->isVerified() && ! $candidate->isAnonymised();
    }

    /** @throws RecruitmentRefused */
    public function send(Application $application, EmailTemplateKey $key, ?string $message = null): ?EmailLog
    {
        $message = trim((string) $message);

        if (! in_array($key, EmailTemplateKey::recruitment(), true)) {
            throw new RecruitmentRefused('not_recruitment_email');
        }

        if ($key->needsMessage() && $message === '') {
            throw new RecruitmentRefused('message_required');
        }

        $candidate = $application->candidate;

        if (! self::canEmail($candidate)) {
            return null;
        }

        return $this->outbox->queue(
            new RecruitmentMail($candidate, $application, $key, mb_substr($message, 0, self::MAX_MESSAGE)),
            $candidate->email,
            $candidate->preferred_locale,
            $candidate,
        );
    }

    /**
     * @param  iterable<Application>  $applications
     * @return array{sent: int, skipped: int}
     *
     * @throws RecruitmentRefused
     */
    public function sendMany(iterable $applications, EmailTemplateKey $key, ?string $message = null): array
    {
        $result = ['sent' => 0, 'skipped' => 0];

        foreach ($applications as $application) {
            $this->send($application, $key, $message) ? $result['sent']++ : $result['skipped']++;
        }

        return $result;
    }
}
