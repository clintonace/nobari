<?php

namespace App\Models;

use App\Models\Concerns\HasTranslationReview;
use App\Support\Careers\EngagementType;
use App\Support\Careers\JobStatus;
use App\Support\Careers\SalaryPeriod;
use App\Support\Careers\WorkArrangement;
use App\Support\Careers\Workstream;
use App\Support\Countries;
use App\Support\Locales;
use App\Support\PageCache;
use Database\Factories\JobRoleFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Number;
use Illuminate\Support\Str;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Translatable\HasTranslations;

/**
 * A job role on the Careers page.
 *
 * - Listed while published, past its publish date and not past its deadline.
 *   The deadline is a date: the role is open until the end of that day in
 *   config('careers.timezone'); `roles:close-expired` then closes it.
 * - Closed roles keep their page (with a "closed" message); drafts are 404.
 * - `responsibilities` is text with one item per line; the skills are lists.
 *
 * @property string $slug
 * @property Workstream $workstream
 * @property WorkArrangement $work_arrangement
 * @property EngagementType $engagement_type
 * @property SalaryPeriod|null $salary_period
 * @property JobStatus $status
 * @property Carbon|null $deadline
 * @property Carbon|null $published_at
 * @property Carbon|null $closed_at
 */
class JobRole extends Model
{
    /** @use HasFactory<JobRoleFactory> */
    use HasFactory;

    use HasTranslationReview;
    use HasTranslations;
    use LogsActivity;

    protected $fillable = [
        'slug',
        'title',
        'workstream',
        'summary',
        'responsibilities',
        'required_skills',
        'preferred_skills',
        'city',
        'country',
        'work_arrangement',
        'engagement_type',
        'salary_min',
        'salary_max',
        'salary_currency',
        'salary_period',
        'deadline',
        'status',
        'published_at',
        'closed_at',
        'share_image_id',
    ];

    /** @var list<string> */
    public array $translatable = [
        'title',
        'summary',
        'responsibilities',
        'required_skills',
        'preferred_skills',
    ];

    protected function casts(): array
    {
        return [
            'workstream' => Workstream::class,
            'work_arrangement' => WorkArrangement::class,
            'engagement_type' => EngagementType::class,
            'salary_period' => SalaryPeriod::class,
            'status' => JobStatus::class,
            'salary_min' => 'integer',
            'salary_max' => 'integer',
            'deadline' => 'date',
            'published_at' => 'datetime',
            'closed_at' => 'datetime',
            'translation_reviews' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (JobRole $role) {
            $role->slug = Str::slug($role->slug);
            $role->country = strtoupper((string) $role->country);

            if ($role->status === JobStatus::Published && $role->published_at === null) {
                $role->published_at = now();
            }

            // A draft has no publish date: publishing it later sets one.
            if ($role->status === JobStatus::Draft) {
                $role->published_at = null;
            }

            if ($role->status === JobStatus::Closed) {
                $role->closed_at ??= now();
            } else {
                $role->closed_at = null;
            }

            if ($role->salary_min === null && $role->salary_max === null) {
                $role->salary_currency = null;
                $role->salary_period = null;
            }
        });

        // Roles appear on the homepage and have cached pages of their own.
        static::saved(fn () => PageCache::flush());
        static::deleted(fn () => PageCache::flush());
    }

    public function requiredTranslatableAttributes(): array
    {
        return ['title', 'summary', 'responsibilities', 'required_skills'];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('recruitment')
            ->logOnly(['slug', 'title', 'workstream', 'status', 'deadline', 'published_at', 'closed_at', 'work_arrangement', 'engagement_type', 'city', 'country'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    public function applications(): HasMany
    {
        return $this->hasMany(Application::class);
    }

    public function shareImage(): BelongsTo
    {
        return $this->belongsTo(MediaAsset::class, 'share_image_id');
    }

    /* ------------------------------------------------------------------
     | Dates and state
     * ------------------------------------------------------------------ */

    /** Today in the careers timezone, as a date string (deadlines are compared to it). */
    public static function today(): string
    {
        return now(config('careers.timezone'))->toDateString();
    }

    /** The moment the role closes: the end of the deadline day in the careers timezone. */
    public function closesAt(): ?Carbon
    {
        return $this->deadline
            ? Carbon::parse($this->deadline->toDateString(), config('careers.timezone'))->endOfDay()
            : null;
    }

    public function isPastDeadline(): bool
    {
        return $this->deadline !== null && $this->deadline->toDateString() < self::today();
    }

    /** On the Careers page and open for applications. */
    public function isOpen(): bool
    {
        return $this->status === JobStatus::Published
            && ($this->published_at === null || $this->published_at->lte(now()))
            && ! $this->isPastDeadline();
    }

    /** Published, but set to go live at a later time. */
    public function isScheduled(): bool
    {
        return $this->status === JobStatus::Published && (bool) $this->published_at?->isFuture();
    }

    /** Has a public page that says the role is closed. */
    public function isClosed(): bool
    {
        return $this->status === JobStatus::Closed
            || ($this->status === JobStatus::Published && $this->isPastDeadline());
    }

    /** Published (and not scheduled for later), not past the deadline. */
    public function scopeListed(Builder $query): void
    {
        $query->where('status', JobStatus::Published)
            ->where(fn (Builder $query) => $query->whereNull('published_at')->orWhere('published_at', '<=', now()))
            ->where(fn (Builder $query) => $query->whereNull('deadline')->orWhere('deadline', '>=', self::today()));
    }

    /** Still published, but the deadline has passed: `roles:close-expired` closes these. */
    public function scopeExpired(Builder $query): void
    {
        $query->where('status', JobStatus::Published)->where('deadline', '<', self::today());
    }

    /* ------------------------------------------------------------------
     | Display
     * ------------------------------------------------------------------ */

    /**
     * A translatable value in $locale, or the English one when that language is empty
     * (so a role never shows an empty section while its German text is being written).
     */
    public function translated(string $attribute, ?string $locale = null): mixed
    {
        $value = $this->getTranslation($attribute, $locale ?? app()->getLocale(), false);

        return filled($value) ? $value : $this->getTranslation($attribute, Locales::source(), false);
    }

    /** @return list<string> */
    public function responsibilityList(?string $locale = null): array
    {
        return collect(preg_split('/\R/', (string) $this->translated('responsibilities', $locale)))
            ->map(fn (string $line) => trim(preg_replace('/^\s*(?:[-*•]|\d+[.)])\s+/u', '', $line)))
            ->filter()
            ->values()
            ->all();
    }

    /** @return list<string> */
    public function skillList(string $attribute, ?string $locale = null): array
    {
        return array_values(array_filter((array) $this->translated($attribute, $locale), 'filled'));
    }

    /** "Berlin, Germany", or just the country. */
    public function location(?string $locale = null): string
    {
        return collect([$this->city, Countries::name($this->country, $locale)])->filter()->implode(', ');
    }

    /** "€45,000–€55,000 per year", "from €45,000 per year", or null. */
    public function salaryText(?string $locale = null): ?string
    {
        if ($this->salary_min === null && $this->salary_max === null) {
            return null;
        }

        $locale ??= app()->getLocale();
        $money = fn (int $amount) => Number::currency($amount, $this->salary_currency ?? 'EUR', $locale, 0);
        $period = $this->salary_period?->label($locale);

        $amount = match (true) {
            $this->salary_min !== null && $this->salary_max !== null && $this->salary_min !== $this->salary_max => $money($this->salary_min).'–'.$money($this->salary_max),
            $this->salary_min !== null && $this->salary_max === null => __('careers.salary.from', ['amount' => $money($this->salary_min)], $locale),
            $this->salary_min === null => __('careers.salary.up_to', ['amount' => $money($this->salary_max)], $locale),
            default => $money($this->salary_min),
        };

        return $period ? __('careers.salary.per', ['amount' => $amount, 'period' => $period], $locale) : $amount;
    }

    /**
     * Public URL in a language, e.g. /de/karriere/data-analyst. Built from
     * lang/{locale}/routes.php so it also works from the admin and queued jobs.
     */
    public function publicUrl(?string $locale = null): string
    {
        $locale ??= app()->getLocale();

        return url($locale.'/'.str_replace('{slug}', $this->slug, trans('routes.role', [], $locale)));
    }

    /** The role's own share image, or the default careers one. */
    public function shareImageUrl(): string
    {
        return $this->shareImage?->shareImageUrl() ?? asset(config('careers.share_image'));
    }
}
