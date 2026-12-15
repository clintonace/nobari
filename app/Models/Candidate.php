<?php

namespace App\Models;

use App\Jobs\IndexCvTextJob;
use App\Mail\CandidatePasswordResetMail;
use App\Services\EmailOutbox;
use App\Support\Talent\Availability;
use App\Support\Talent\CandidateStatus;
use App\Support\Talent\Discipline;
use App\Support\Talent\ExperienceLevel;
use App\Support\Talent\FillMethod;
use App\Support\Talent\GermanLevel;
use App\Support\Talent\SavedCvScan;
use App\Support\Talent\WorkPreference;
use Database\Factories\CandidateFactory;
use Illuminate\Auth\Authenticatable;
use Illuminate\Auth\Passwords\CanResetPassword;
use Illuminate\Contracts\Auth\Authenticatable as AuthenticatableContract;
use Illuminate\Contracts\Auth\CanResetPassword as CanResetPasswordContract;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * A Talent Network candidate (one per email address).
 *
 * - Pending until the email is confirmed through the signed link, then Active.
 * - The CV lives on the private "cvs" disk under a random file name; it is never
 *   in public storage and has no public URL.
 * - Personal details are not written to the activity log: only status changes.
 * - cv_text holds the CV's text (IndexCvTextJob) for the full-text search; it
 *   is filled after every new CV.
 * - Anonymised once the Talent Network consent has ended (see Anonymiser):
 *   the row stays for the numbers, without personal data.
 * - Phase 11: the candidate dashboard. A confirmed candidate can set a
 *   password and log in with the "candidate" guard (never the staff "web"
 *   guard), optionally with an authenticator app (Laravel Fortify). Replaced
 *   CVs are kept as versions (cvVersions(), CandidateCv).
 *
 * @property string $email
 * @property string $phone
 * @property Discipline $discipline
 * @property ExperienceLevel $experience_level
 * @property Availability $availability
 * @property WorkPreference $work_arrangement
 * @property CandidateStatus $status
 * @property array<string, string>|null $source
 * @property array<string, mixed>|null $pending_update
 * @property Carbon|null $email_verified_at
 * @property string|null $cv_path
 * @property string|null $cv_text
 * @property Carbon|null $anonymised_at
 * @property string|null $password
 * @property Carbon|null $password_set_at
 * @property Carbon|null $last_login_at
 * @property GermanLevel|null $german_level
 * @property bool $job_alerts
 * @property Carbon|null $job_alerts_at
 */
class Candidate extends Model implements AuthenticatableContract, CanResetPasswordContract
{
    use Authenticatable;
    use CanResetPassword;

    /** @use HasFactory<CandidateFactory> */
    use HasFactory;

    use LogsActivity;
    use TwoFactorAuthenticatable;

    protected $fillable = [
        'name',
        'email',
        'phone',
        'country',
        'city',
        'discipline',
        'job_title',
        'experience_level',
        'preferred_role',
        'linkedin_url',
        'portfolio_url',
        'availability',
        'work_arrangement',
        'statement',
        'preferred_locale',
        'source',
        'status',
        'email_verified_at',
        'autofill_used',
        'fields_edited_count',
        'fill_method',
        'cv_path',
        'cv_original_name',
        'cv_mime',
        'cv_size',
        'cv_uploaded_at',
        'pending_update',
        'cv_text',
        'cv_indexed_at',
        'anonymised_at',
        'german_level',
        'job_alerts',
        'job_alerts_at',
    ];

    /** The columns of the FULLTEXT index (see the search migration). */
    public const SEARCH_COLUMNS = ['name', 'job_title', 'preferred_role', 'city', 'statement', 'cv_text'];

    protected $hidden = [
        'pending_update',
        'cv_text',
        'password',
        'remember_token',
        'two_factor_secret',
        'two_factor_recovery_codes',
    ];

    /** CV files to delete once the record is gone (collected before the versions cascade away). */
    private array $filesToDelete = [];

    protected function casts(): array
    {
        return [
            'discipline' => Discipline::class,
            'experience_level' => ExperienceLevel::class,
            'availability' => Availability::class,
            'work_arrangement' => WorkPreference::class,
            'status' => CandidateStatus::class,
            'source' => 'array',
            'pending_update' => 'array',
            'email_verified_at' => 'datetime',
            'cv_uploaded_at' => 'datetime',
            'cv_indexed_at' => 'datetime',
            'anonymised_at' => 'datetime',
            'autofill_used' => 'boolean',
            'fields_edited_count' => 'integer',
            'fill_method' => FillMethod::class,
            'cv_size' => 'integer',
            'password' => 'hashed',
            'password_set_at' => 'datetime',
            'two_factor_confirmed_at' => 'datetime',
            'last_login_at' => 'datetime',
            'german_level' => GermanLevel::class,
            'job_alerts' => 'boolean',
            'job_alerts_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Candidate $candidate) {
            $candidate->email = self::normalizeEmail($candidate->email);
            $candidate->country = strtoupper((string) $candidate->country);
        });

        // A new CV: read its text for the search once the change is saved.
        static::created(function (Candidate $candidate) {
            if ($candidate->cv_path) {
                IndexCvTextJob::dispatch($candidate->getKey())->afterCommit();
            }
        });

        static::updated(function (Candidate $candidate) {
            if ($candidate->wasChanged('cv_path')) {
                IndexCvTextJob::dispatch($candidate->getKey())->afterCommit();
            }
        });

        // The CV files go with the record (also one waiting for confirmation and
        // the replaced versions, whose rows the database removes with it).
        static::deleting(function (Candidate $candidate) {
            $candidate->filesToDelete = $candidate->cvPaths();
        });

        static::deleted(function (Candidate $candidate) {
            $disk = Storage::disk(config('talent.cv.disk'));

            foreach ($candidate->filesToDelete as $path) {
                $disk->delete($path);
                SavedCvScan::forgetPath($path); // Phase 11 addition
            }
        });
    }

    /**
     * Every CV file the record points to: the current one, one held with
     * changes waiting for confirmation, and the replaced versions (Phase 11).
     *
     * @return list<string>
     */
    public function cvPaths(): array
    {
        $versions = $this->exists ? $this->cvVersions()->pluck('path')->all() : [];

        return array_values(array_unique(array_filter([
            $this->cv_path,
            $this->pending_update['cv']['path'] ?? null,
            ...$versions,
        ])));
    }

    /** Academic qualifications (Phase 11 addition), in the candidate's order. */
    public function educations(): HasMany
    {
        return $this->hasMany(CandidateEducation::class)->orderBy('position')->orderBy('id');
    }

    /** Work experience (Phase 11 addition), in the candidate's order. */
    public function experiences(): HasMany
    {
        return $this->hasMany(CandidateExperience::class)->orderBy('position')->orderBy('id');
    }

    /** Replaced CVs (Phase 11), newest first. */
    public function cvVersions(): HasMany
    {
        return $this->hasMany(CandidateCv::class)->latest('replaced_at')->latest('id');
    }

    /**
     * Keeps the current CV as a version before it is replaced (Phase 11):
     * the file stays where it is and the history row points at it.
     */
    public function archiveCurrentCv(): ?CandidateCv
    {
        if (blank($this->cv_path)) {
            return null;
        }

        return $this->cvVersions()->create([
            'path' => $this->cv_path,
            'original_name' => $this->cv_original_name,
            'mime' => $this->cv_mime,
            'size' => $this->cv_size,
            'uploaded_at' => $this->cv_uploaded_at,
            'replaced_at' => now(),
        ]);
    }

    /** Whether the candidate has set a password for the dashboard (Phase 11). */
    public function hasPassword(): bool
    {
        return filled($this->password);
    }

    /**
     * The "set or reset your password" email (Phase 11): queued through the
     * email outbox in the candidate's language, like every other email.
     */
    public function sendPasswordResetNotification(#[\SensitiveParameter] $token): void
    {
        app(EmailOutbox::class)->queue(
            new CandidatePasswordResetMail($this, $token),
            $this->email,
            $this->preferred_locale ?: config('app.fallback_locale'),
            $this,
        );
    }

    public static function normalizeEmail(?string $email): string
    {
        return mb_strtolower(trim((string) $email));
    }

    public function skills(): BelongsToMany
    {
        return $this->belongsToMany(Skill::class)->orderBy('name');
    }

    public function consents(): HasMany
    {
        return $this->hasMany(Consent::class);
    }

    public function emailLogs(): HasMany
    {
        return $this->hasMany(EmailLog::class);
    }

    public function applications(): HasMany
    {
        return $this->hasMany(Application::class);
    }

    /** The dashboard inbox (Phase 11 addition): copies of the emails sent to them, newest first. */
    public function messages(): HasMany
    {
        return $this->hasMany(CandidateMessage::class)->latest()->latest('id');
    }

    /** Internal notes, newest first. */
    public function notes(): HasMany
    {
        return $this->hasMany(CandidateNote::class)->latest()->latest('id');
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class)->orderBy('name');
    }

    public function isVerified(): bool
    {
        return $this->email_verified_at !== null;
    }

    public function isAnonymised(): bool
    {
        return $this->anonymised_at !== null;
    }

    /**
     * Full-text search across the profile and the CV's text (MySQL FULLTEXT,
     * ngram parser, so parts of words and German compounds match too), plus
     * the email address and skill names. Every word must match somewhere.
     *
     * @param  Builder<Candidate>  $query
     */
    public function scopeMatching(Builder $query, ?string $search): Builder
    {
        $words = self::searchWords($search);

        if ($words === []) {
            return $query;
        }

        $fullText = $query->getConnection()->getDriverName() === 'mysql';

        foreach ($words as $word) {
            $query->where(function (Builder $query) use ($word, $fullText) {
                $like = '%'.addcslashes($word, '%_\\').'%';

                if ($fullText) {
                    $query->whereFullText(self::SEARCH_COLUMNS, '"'.$word.'"', ['mode' => 'boolean']);
                } else {
                    foreach (self::SEARCH_COLUMNS as $column) {
                        $query->orWhere($column, 'like', $like);
                    }
                }

                $query->orWhere('email', 'like', $like)
                    ->orWhereHas('skills', fn (Builder $query) => $query->where('name', 'like', $like))
                    ->orWhereHas('tags', fn (Builder $query) => $query->where('name', 'like', $like));
            });
        }

        return $query;
    }

    /**
     * The search split into terms. Quotes keep a phrase together ("data
     * analyst"); a word of one or two letters is joined to its neighbour, so
     * "Power BI" or "SAP FI" is searched as a phrase, not as "bi" anywhere.
     * Characters the boolean full-text syntax reads as operators are dropped.
     *
     * @return list<string>
     */
    public static function searchWords(?string $search): array
    {
        $search = mb_substr(trim((string) $search), 0, 200);
        preg_match_all('/"([^"]+)"|(\S+)/u', $search, $matches, PREG_SET_ORDER);

        $terms = [];

        foreach ($matches as $match) {
            $quoted = ($match[1] ?? '') !== '';
            $word = preg_replace('/[+\-<>()~*"@,;]+/u', ' ', $quoted ? $match[1] : $match[2]);
            $word = trim(preg_replace('/\s+/u', ' ', $word));

            if ($word === '') {
                continue;
            }

            $short = ! $quoted && mb_strlen($word) < 3;
            $last = array_key_last($terms);

            if ($last !== null && ($short || $terms[$last]['short'])) {
                $terms[$last] = ['text' => $terms[$last]['text'].' '.$word, 'short' => false];
            } else {
                $terms[] = ['text' => $word, 'short' => $short];
            }
        }

        $words = array_filter(array_column($terms, 'text'), fn (string $term) => mb_strlen($term) >= 2);

        return array_slice(array_values(array_unique($words)), 0, 8);
    }

    public function firstName(): string
    {
        return strtok(trim($this->name), ' ') ?: $this->name;
    }

    /**
     * What the candidate applied for, for emails: the title of their latest
     * role in $locale, or "the NOBARI Talent Network" without a role.
     */
    public function roleTitleFor(string $locale): string
    {
        $application = $this->applications()->with('jobRole')->latest('applied_at')->latest('id')->first();

        if ($application === null || $application->is_general) {
            return (string) __('email_templates.no_role', [], $locale);
        }

        return (string) ($application->jobRole?->translated('title', $locale) ?? $application->role_title);
    }

    /**
     * Ties a verification link to the address it was sent to and, for changes
     * held for confirmation, to that one submission: an older link cannot
     * apply a newer (possibly someone else's) submission.
     */
    public function verificationHash(): string
    {
        return sha1($this->email.'|'.($this->pending_update['submitted_at'] ?? ''));
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('recruitment')
            ->logOnly(['status', 'email_verified_at'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }
}
