<?php

namespace App\Models;

use App\Support\Talent\ApplicationStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * A candidate's application for one role (one per candidate and role), or
 * their "general" application to the Talent Network (is_general, no role).
 * Every candidate has at least one, so everyone is on the recruitment board.
 *
 * Status and reviewer changes are written to the activity log;
 * status_changed_at says since when it is in its column. Every status it has
 * had is also kept in statusChanges (Phase 11 addition): the candidate's
 * "How your application moved", kept for as long as the application exists.
 *
 * @property ApplicationStatus $status
 * @property Carbon $applied_at
 * @property Carbon|null $status_changed_at
 * @property string $role_title
 * @property bool $is_general
 */
class Application extends Model
{
    use LogsActivity;

    protected $fillable = [
        'candidate_id',
        'job_role_id',
        'is_general',
        'role_title',
        'status',
        'reviewer_id',
        'status_changed_at',
        'applied_at',
    ];

    /** Stored as role_title of general applications (the admin shows a translated label). */
    public const GENERAL_TITLE = 'Talent Network';

    protected function casts(): array
    {
        return [
            'status' => ApplicationStatus::class,
            'is_general' => 'boolean',
            'applied_at' => 'datetime',
            'status_changed_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Application $application) {
            if ($application->isDirty('status') || $application->status_changed_at === null) {
                $application->status_changed_at = now();
            }
        });

        static::created(fn (Application $application) => $application->recordStatus());

        static::updated(function (Application $application) {
            if ($application->wasChanged('status')) {
                $application->recordStatus();
            }
        });
    }

    private function recordStatus(): void
    {
        $this->statusChanges()->create([
            'status' => $this->status,
            'changed_at' => $this->status_changed_at ?? now(),
        ]);
    }

    /**
     * The candidate's general application (created if missing): New until the
     * email address is confirmed, then Received.
     */
    public static function generalFor(Candidate $candidate, mixed $appliedAt = null): self
    {
        return $candidate->applications()->firstOrCreate(
            ['is_general' => true],
            [
                'role_title' => self::GENERAL_TITLE,
                'status' => $candidate->isVerified() ? ApplicationStatus::Received : ApplicationStatus::New,
                'applied_at' => $appliedAt ?? now(),
            ],
        );
    }

    /** The role's title, or "Talent Network (general)" in the admin's language. */
    public function displayTitle(): string
    {
        return $this->is_general ? __('admin.applications.general') : $this->role_title;
    }

    /** For emails: the role's title in $locale, or "the NOBARI Talent Network". */
    public function titleFor(string $locale): string
    {
        if ($this->is_general) {
            return (string) __('email_templates.no_role', [], $locale);
        }

        return (string) ($this->jobRole?->translated('title', $locale) ?? $this->role_title);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }

    /**
     * Applications of profiles that still exist as people (not anonymised):
     * the ones the board and the list show.
     *
     * @param  Builder<Application>  $query
     */
    public function scopeVisible(Builder $query): Builder
    {
        return $query->whereHas('candidate', fn (Builder $query) => $query->whereNull('anonymised_at'));
    }

    /** @param  Builder<Application>  $query */
    public function scopeForRole(Builder $query, ?string $role): Builder
    {
        return match (true) {
            blank($role) => $query,
            $role === 'general' => $query->where('is_general', true),
            default => $query->where('job_role_id', $role),
        };
    }

    public function candidate(): BelongsTo
    {
        return $this->belongsTo(Candidate::class);
    }

    public function jobRole(): BelongsTo
    {
        return $this->belongsTo(JobRole::class);
    }

    /** Every status it has had, oldest first (Phase 11 addition). */
    public function statusChanges(): HasMany
    {
        return $this->hasMany(ApplicationStatusChange::class)->oldest('changed_at')->oldest('id');
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('recruitment')
            ->logOnly(['status', 'job_role_id', 'reviewer_id'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }
}
