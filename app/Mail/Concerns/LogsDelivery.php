<?php

namespace App\Mail\Concerns;

use App\Models\EmailLog;
use Throwable;

/**
 * For queued mails that are tracked in the email log (App\Models\EmailLog).
 *
 * - App\Services\EmailOutbox sets $emailLogId before queueing.
 * - The id travels with the mail into the MessageSent event's data, where
 *   App\Listeners\RecordSentEmail marks the entry "sent".
 * - failed() runs once the queue gives up (after $tries attempts) and marks
 *   the entry "failed" with the error.
 */
trait LogsDelivery
{
    public ?int $emailLogId = null;

    /** Attempts before the email counts as failed, and the waits between them (seconds). */
    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [60, 300];

    public function failed(Throwable $exception): void
    {
        if ($this->emailLogId !== null) {
            EmailLog::query()->find($this->emailLogId)?->markFailed($exception->getMessage());
        }
    }
}
