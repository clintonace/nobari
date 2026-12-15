<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A message in the candidate's dashboard inbox (Phase 11 addition): a copy of
 * an email the site sent them, written when the email is queued
 * (App\Services\EmailOutbox), so it is there straight away even while the
 * email is still on its way. The email is sent as before.
 *
 * kind  the email template key ("assessment_invitation", "job_alert"…) or
 *       "broadcast" for a message staff wrote.
 * body  HTML made by the site from the email's Markdown: anything a
 *       candidate or staff member typed in it is escaped.
 *
 * @property string $kind
 * @property string $subject
 * @property string $body
 * @property string|null $button_label
 * @property string|null $button_url
 * @property Carbon|null $read_at
 * @property Carbon $created_at
 */
class CandidateMessage extends Model
{
    public const UPDATED_AT = null;

    public const BROADCAST = 'broadcast';

    protected $fillable = [
        'email_log_id',
        'broadcast_id',
        'kind',
        'subject',
        'body',
        'button_label',
        'button_url',
        'read_at',
    ];

    protected function casts(): array
    {
        return [
            'read_at' => 'datetime',
        ];
    }

    public function candidate(): BelongsTo
    {
        return $this->belongsTo(Candidate::class);
    }

    public function broadcast(): BelongsTo
    {
        return $this->belongsTo(Broadcast::class);
    }

    public function emailLog(): BelongsTo
    {
        return $this->belongsTo(EmailLog::class);
    }

    public function isRead(): bool
    {
        return $this->read_at !== null;
    }

    public function markRead(): void
    {
        if ($this->read_at === null) {
            $this->forceFill(['read_at' => now()])->save();
        }
    }

    /** @param  Builder<CandidateMessage>  $query */
    public function scopeUnread(Builder $query): Builder
    {
        return $query->whereNull('read_at');
    }

    /** A short plain-text preview for the inbox list. */
    public function preview(int $length = 140): string
    {
        $text = html_entity_decode(strip_tags(str_replace(['<br>', '</p>', '</li>'], ' ', $this->body)), ENT_QUOTES | ENT_HTML5);

        return str(preg_replace('/\s+/u', ' ', $text))->trim()->limit($length)->toString();
    }
}
