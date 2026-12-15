<?php

namespace App\Mail\Contracts;

/**
 * An email that also goes into the candidate's dashboard inbox (Phase 11
 * addition). App\Services\EmailOutbox asks for the copy when it queues the
 * email to a candidate; the email itself is still sent.
 */
interface HasInboxCopy
{
    /**
     * The message as the inbox shows it, in $locale; null when this email is
     * not shown there (for example a sign-in link).
     *
     * body: HTML built by the site; anything typed by a candidate or staff is escaped.
     *
     * @return array{kind: string, subject: string, body: string, button_label: string|null, button_url: string|null, broadcast_id?: int|null}|null
     */
    public function inboxCopy(string $locale): ?array;
}
