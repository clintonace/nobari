<?php

namespace App\Models;

use Database\Factories\SkillFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Str;

/**
 * One entry in the managed skills list (Admin → Skills).
 * The registration form suggests approved skills only; skills that candidates
 * type in themselves are saved unapproved for a recruiter to review.
 *
 * @property string $name
 * @property string $slug
 * @property bool $is_approved
 */
class Skill extends Model
{
    /** @use HasFactory<SkillFactory> */
    use HasFactory;

    protected $fillable = ['name', 'slug', 'is_approved'];

    protected function casts(): array
    {
        return ['is_approved' => 'boolean'];
    }

    protected static function booted(): void
    {
        static::saving(function (Skill $skill) {
            $skill->name = self::clean($skill->name);
            $skill->slug = self::slugFor($skill->name);
        });
    }

    public function candidates(): BelongsToMany
    {
        return $this->belongsToMany(Candidate::class);
    }

    public function scopeApproved(Builder $query): void
    {
        $query->where('is_approved', true);
    }

    /** Collapses spaces and trims; keeps the candidate's capitalisation ("Power BI"). */
    public static function clean(string $name): string
    {
        return trim(preg_replace('/\s+/u', ' ', strip_tags($name)));
    }

    /** "C++" and "C#" stay distinct from "C": symbols are spelled out before slugging. */
    public static function slugFor(string $name): string
    {
        return Str::slug(str_replace(['+', '#', '.'], [' plus ', ' sharp ', ' dot '], mb_strtolower(self::clean($name))));
    }

    /**
     * The skills for these names: existing ones are matched by slug, new ones
     * are created unapproved.
     *
     * @param  list<string>  $names
     * @return list<int>
     */
    public static function idsFor(array $names): array
    {
        return collect($names)
            ->map(fn (string $name) => self::clean($name))
            ->filter()
            ->unique(fn (string $name) => self::slugFor($name))
            ->map(fn (string $name) => self::query()->firstOrCreate(
                ['slug' => self::slugFor($name)],
                ['name' => $name, 'is_approved' => false],
            )->id)
            ->values()
            ->all();
    }
}
