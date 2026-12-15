<?php

namespace App\Services;

use App\Mail\Contracts\HasInboxCopy;
use App\Mail\TemplatedMail;
use App\Models\Candidate;
use App\Models\EmailLog;
use App\Support\Email\EmailStatus;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Mail;
use InvalidArgumentException;
use Throwable;

/**
 * The one way the site sends email: writes the email log entry ("queued"),
 * then puts the mail on the queue in the given language. Nothing is sent
 * inline, so a slow or broken mail server never slows down a form.
 *
 * Phase 11 addition: an email to a candidate that has an inbox copy
 * (App\Mail\Contracts\HasInboxCopy) is also put in their dashboard inbox
 * (App\Models\CandidateMessage) straight away. If that copy fails, the email
 * is still sent.
 */
class EmailOutbox
{
    public function queue(Mailable $mail, string $to, string $locale, ?Candidate $candidate = null, ?string $template = null): EmailLog
    {
        if (! $mail instanceof ShouldQueue || ! property_exists($mail, 'emailLogId')) {
            throw new InvalidArgumentException($mail::class.' must be queued and use App\Mail\Concerns\LogsDelivery.');
        }

        $template ??= $mail instanceof TemplatedMail ? $mail->templateKey()->value : null;

        $log = EmailLog::query()->create([
            'candidate_id' => $candidate?->getKey(),
            'template' => $template ?? class_basename($mail),
            'mailable' => class_basename($mail),
            'recipient' => $to,
            'locale' => $locale,
            'status' => EmailStatus::Queued,
        ]);

        if ($candidate !== null && $mail instanceof HasInboxCopy && Candidate::normalizeEmail($to) === Candidate::normalizeEmail($candidate->email)) {
            $this->copyToInbox($mail, $candidate, $locale, $log);
        }

        $mail->emailLogId = $log->id;

        Mail::to($to)->locale($locale)->queue($mail);

        return $log;
    }

    private function copyToInbox(HasInboxCopy $mail, Candidate $candidate, string $locale, EmailLog $log): void
    {
        try {
            $copy = $mail->inboxCopy($locale);

            if ($copy === null) {
                return;
            }

            $candidate->messages()->create([
                'email_log_id' => $log->id,
                'broadcast_id' => $copy['broadcast_id'] ?? null,
                'kind' => $copy['kind'],
                'subject' => mb_substr($copy['subject'], 0, 250),
                'body' => $copy['body'],
                'button_label' => $copy['button_label'] !== null ? mb_substr($copy['button_label'], 0, 120) : null,
                'button_url' => $copy['button_url'],
            ]);
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}
