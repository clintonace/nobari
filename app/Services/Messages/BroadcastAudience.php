<?php

namespace App\Services\Messages;

use App\Models\Candidate;
use App\Models\JobRole;
use App\Models\Skill;
use App\Models\Tag;
use App\Support\Countries;
use App\Support\Talent\ApplicationStatus;
use App\Support\Talent\Discipline;
use App\Support\Talent\ExperienceLevel;
use App\Support\Talent\GermanLevel;
use Illuminate\Database\Eloquent\Builder;

/**
 * Who a message from staff goes to (Phase 11 addition), as stored in
 * App\Models\Broadcast::$audience:
 *
 *   ['mode' => 'all']                                   everyone in the Talent Network
 *   ['mode' => 'category', 'disciplines' => [...], …]   candidates matching every chosen category
 *   ['mode' => 'candidates', 'candidates' => [ids]]     chosen candidates (or one)
 *
 * Categories (each optional, a list of values; a candidate matches a category
 * when they have any of its values): disciplines, experience_levels,
 * german_levels, countries, tags, skills, roles (applied for), application_statuses.
 *
 * Only candidates who confirmed their email address and were not anonymised
 * are ever included (like the recruitment emails).
 */
final class BroadcastAudience
{
    public const ALL = 'all';

    public const CATEGORY = 'category';

    public const CANDIDATES = 'candidates';

    public const CATEGORIES = ['disciplines', 'experience_levels', 'german_levels', 'countries', 'tags', 'skills', 'roles', 'application_statuses'];

    /** @param  array<string, mixed>  $audience */
    private function __construct(private readonly array $audience) {}

    /**
     * Keeps the mode and the filled-in lists only, as ints or strings.
     *
     * @param  array<string, mixed>  $data
     */
    public static function from(array $data): self
    {
        $mode = in_array($data['mode'] ?? null, [self::ALL, self::CATEGORY, self::CANDIDATES], true) ? $data['mode'] : self::CANDIDATES;
        $audience = ['mode' => $mode];

        $keys = match ($mode) {
            self::CATEGORY => self::CATEGORIES,
            self::CANDIDATES => ['candidates'],
            default => [],
        };

        foreach ($keys as $key) {
            $values = array_values(array_unique(array_filter(array_map(
                fn ($value) => is_numeric($value) && in_array($key, ['tags', 'skills', 'roles', 'candidates'], true) ? (int) $value : (string) $value,
                (array) ($data[$key] ?? []),
            ), fn ($value) => $value !== '' && $value !== 0)));

            if ($values !== []) {
                $audience[$key] = $values;
            }
        }

        return new self($audience);
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return $this->audience;
    }

    public function mode(): string
    {
        return $this->audience['mode'];
    }

    /** A category message with no category chosen would go to everyone: not allowed. */
    public function isEmpty(): bool
    {
        return match ($this->mode()) {
            self::ALL => false,
            self::CATEGORY => array_diff(array_keys($this->audience), ['mode']) === [],
            default => empty($this->audience['candidates']),
        };
    }

    /** Candidates who can get emails. */
    public static function reachable(): Builder
    {
        return Candidate::query()->whereNotNull('email_verified_at')->whereNull('anonymised_at');
    }

    /** @return Builder<Candidate> */
    public function query(): Builder
    {
        $query = self::reachable();
        $values = fn (string $key): array => (array) ($this->audience[$key] ?? []);

        if ($this->isEmpty()) {
            return $query->whereRaw('1 = 0');
        }

        if ($this->mode() === self::CANDIDATES) {
            return $query->whereKey($values('candidates'));
        }

        if ($this->mode() === self::CATEGORY) {
            foreach (['disciplines' => 'discipline', 'experience_levels' => 'experience_level', 'german_levels' => 'german_level', 'countries' => 'country'] as $key => $column) {
                if ($values($key) !== []) {
                    $query->whereIn($column, $values($key));
                }
            }

            foreach (['tags' => 'tags', 'skills' => 'skills'] as $key => $relation) {
                if ($values($key) !== []) {
                    $query->whereHas($relation, fn (Builder $related) => $related->whereKey($values($key)));
                }
            }

            if ($values('roles') !== []) {
                $query->whereHas('applications', fn (Builder $applications) => $applications->whereIn('job_role_id', $values('roles')));
            }

            if ($values('application_statuses') !== []) {
                $query->whereHas('applications', fn (Builder $applications) => $applications->whereIn('status', $values('application_statuses')));
            }
        }

        return $query;
    }

    public function count(): int
    {
        return $this->query()->count();
    }

    /** A short description for the admin, e.g. "Field: IT · Country: Nigeria, Ghana". */
    public function summary(): string
    {
        return match ($this->mode()) {
            self::ALL => __('admin.broadcasts.audience.all'),
            self::CANDIDATES => trans_choice('admin.broadcasts.audience.chosen', count($this->audience['candidates'] ?? []), ['count' => count($this->audience['candidates'] ?? [])]),
            default => collect(self::CATEGORIES)
                ->filter(fn (string $key) => ! empty($this->audience[$key]))
                ->map(fn (string $key) => __("admin.broadcasts.categories.{$key}").': '.implode(', ', $this->labels($key, $this->audience[$key])))
                ->implode(' · '),
        };
    }

    /**
     * @param  list<int|string>  $values
     * @return list<string>
     */
    private function labels(string $key, array $values): array
    {
        $options = match ($key) {
            'disciplines' => Discipline::options(),
            'experience_levels' => ExperienceLevel::options(),
            'german_levels' => GermanLevel::options(),
            'countries' => Countries::options(),
            'application_statuses' => ApplicationStatus::options(),
            'tags' => Tag::query()->whereKey($values)->pluck('name', 'id')->all(),
            'skills' => Skill::query()->whereKey($values)->pluck('name', 'id')->all(),
            'roles' => JobRole::query()->whereKey($values)->get()->mapWithKeys(fn (JobRole $role) => [$role->id => (string) $role->translated('title')])->all(),
            default => [],
        };

        return array_values(array_map(fn ($value) => (string) ($options[$value] ?? $value), $values));
    }
}
