<?php

namespace App\Models;

use App\Support\Talent\ConsentType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A consent the candidate gave: its type, the version of the wording they saw
 * (config('talent.consent.version')), the language, and when it starts and ends.
 *
 * @property ConsentType $type
 * @property Carbon $granted_at
 * @property Carbon|null $expires_at
 * @property Carbon|null $withdrawn_at
 * @property Carbon|null $reminder_sent_at
 */
class Consent extends Model
{
    protected $fillable = [
        'candidate_id',
        'job_role_id',
        'type',
        'wording_version',
        'locale',
        'granted_at',
        'expires_at',
        'withdrawn_at',
        'reminder_sent_at',
    ];

    protected function casts(): array
    {
        return [
            'type' => ConsentType::class,
            'granted_at' => 'datetime',
            'expires_at' => 'datetime',
            'withdrawn_at' => 'datetime',
            'reminder_sent_at' => 'datetime',
        ];
    }

    /** Not withdrawn and not ended yet. */
    public function isActive(): bool
    {
        return $this->withdrawn_at === null && ($this->expires_at === null || $this->expires_at->isFuture());
    }

    /** @param  Builder<Consent>  $query */
    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNull('withdrawn_at')
            ->where(fn (Builder $query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()));
    }

    public function candidate(): BelongsTo
    {
        return $this->belongsTo(Candidate::class);
    }

    public function jobRole(): BelongsTo
    {
        return $this->belongsTo(JobRole::class);
    }
}
