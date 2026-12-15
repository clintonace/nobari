<?php

namespace App\Models;

use App\Support\Locales;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Translatable\HasTranslations;

/**
 * A message staff wrote and sent to a group of candidates (Phase 11 addition):
 * everyone, a category (field, level, country, tags…), chosen candidates or
 * one person. Sent by App\Services\Messages\BroadcastSender: one queued email
 * per candidate (App\Mail\BroadcastMail), in their language, and a copy in
 * their dashboard inbox. Never edited once sent.
 *
 * subject, body  Markdown text in English and German; German falls back to English.
 * audience       how the recipients were chosen (App\Services\Messages\BroadcastAudience).
 *
 * @property array<string, mixed> $audience
 * @property int $recipients_count
 * @property Carbon|null $sent_at
 */
class Broadcast extends Model
{
    use HasTranslations;
    use LogsActivity;

    protected $fillable = [
        'subject',
        'body',
        'audience',
        'recipients_count',
        'sent_by',
        'sent_at',
    ];

    /** @var list<string> */
    public array $translatable = ['subject', 'body'];

    protected function casts(): array
    {
        return [
            'audience' => 'array',
            'sent_at' => 'datetime',
        ];
    }

    /** The text in $locale, or in English when it has none. */
    public function text(string $field, string $locale): string
    {
        $value = $this->getTranslation($field, $locale, false);

        return (string) (filled($value) ? $value : $this->getTranslation($field, Locales::source(), false));
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sent_by');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(CandidateMessage::class);
    }

    /** @return array<string, int> How many of its emails are queued, sent, failed or bounced. */
    public function emailStatusCounts(): array
    {
        return EmailLog::query()
            ->whereIn('id', $this->messages()->whereNotNull('email_log_id')->select('email_log_id'))
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->map(fn ($total) => (int) $total)
            ->all();
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('recruitment')
            ->logOnly(['recipients_count', 'sent_at'])
            ->dontSubmitEmptyLogs();
    }
}
