<?php

namespace App\Support\Email;

/**
 * Delivery status of one email in the email log.
 *
 * queued → sent (the mail server accepted it) or failed (every attempt
 * failed). bounced is set when the mail provider reports a bounce: that needs
 * the production provider's webhook (Phase 11); SMTP alone does not report it.
 */
enum EmailStatus: string
{
    case Queued = 'queued';
    case Sent = 'sent';
    case Failed = 'failed';
    case Bounced = 'bounced';

    public function label(): string
    {
        return __("admin.email_logs.status.{$this->value}");
    }

    public function color(): string
    {
        return match ($this) {
            self::Queued => 'gray',
            self::Sent => 'success',
            self::Failed, self::Bounced => 'danger',
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $status) => [$status->value => $status->label()])->all();
    }
}
