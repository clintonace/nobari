<?php

namespace App\Listeners;

use App\Models\EmailLog;
use Illuminate\Mail\Events\MessageSent;

/**
 * Marks an email log entry "sent" when the mail server has accepted the
 * message. The entry's id comes from the mail's public $emailLogId, which
 * Laravel passes along in the event's data.
 */
class RecordSentEmail
{
    public function handle(MessageSent $event): void
    {
        $id = $event->data['emailLogId'] ?? null;

        if (! is_int($id)) {
            return;
        }

        EmailLog::query()->find($id)?->markSent(
            $event->sent->getMessageId(),
            $event->message->getSubject(),
        );
    }
}
