<?php

namespace App\Models;

use App\Support\Email\EmailStatus;
use App\Support\Email\EmailTemplateKey;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * One email the site sent (or tried to). Created as "queued" when the email
 * is put on the queue (App\Services\EmailOutbox), then updated from the mail
 * events: sent (App\Listeners\RecordSentEmail) or failed (the mail's failed()
 * hook, after its last attempt; App\Mail\Concerns\LogsDelivery).
 *
 * @property EmailStatus $status
 * @property string $template
 * @property Carbon|null $sent_at
 * @property Carbon|null $failed_at
 */
class EmailLog extends Model
{
    /** template value for the contact form email (not an editable template). */
    public const CONTACT = 'contact_message';

    protected $fillable = [
        'candidate_id',
        'template',
        'mailable',
        'recipient',
        'locale',
        'subject',
        'status',
        'message_id',
        'sent_at',
        'failed_at',
        'error',
    ];

    protected function casts(): array
    {
        return [
            'status' => EmailStatus::class,
            'sent_at' => 'datetime',
            'failed_at' => 'datetime',
        ];
    }

    public function candidate(): BelongsTo
    {
        return $this->belongsTo(Candidate::class);
    }

    public function templateLabel(): string
    {
        return EmailTemplateKey::tryFrom($this->template)?->label()
            ?? __("admin.email_logs.templates.{$this->template}");
    }

    public function markSent(?string $messageId, ?string $subject): void
    {
        $this->forceFill([
            'status' => EmailStatus::Sent,
            'sent_at' => now(),
            'message_id' => $messageId,
            'subject' => $subject !== null ? Str::limit($subject, 250, '') : $this->subject,
            'error' => null,
        ])->save();
    }

    public function markFailed(string $error): void
    {
        $this->forceFill([
            'status' => EmailStatus::Failed,
            'failed_at' => now(),
            'error' => Str::limit($error, 2000),
        ])->save();
    }

    /** For the mail provider's bounce webhook (Phase 11). */
    public function markBounced(string $reason): void
    {
        $this->forceFill(['status' => EmailStatus::Bounced, 'error' => Str::limit($reason, 2000)])->save();
    }
}
