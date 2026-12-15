<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Str;

/**
 * A recruiter's own label for candidates ("German B2", "Relocation", "Call back
 * in March"). Created on the fly from the candidate page or a bulk action;
 * one tag per spelling (the slug is unique, so "relocation" and "Relocation"
 * are the same tag).
 */
class Tag extends Model
{
    public const MAX_LENGTH = 50;

    protected $fillable = ['name', 'slug'];

    protected static function booted(): void
    {
        static::saving(function (Tag $tag) {
            $tag->name = self::clean($tag->name);
            $tag->slug = self::slugFor($tag->name);
        });
    }

    public function candidates(): BelongsToMany
    {
        return $this->belongsToMany(Candidate::class);
    }

    /** The tag with this name, created if it does not exist yet. */
    public static function named(string $name): self
    {
        $name = self::clean($name);

        return self::query()->firstOrCreate(['slug' => self::slugFor($name)], ['name' => $name]);
    }

    /** @return list<int> Ids for these names (created where needed). */
    public static function idsFor(array $names): array
    {
        return collect($names)
            ->map(fn (mixed $name) => self::clean((string) $name))
            ->filter(fn (string $name) => self::slugFor($name) !== '')
            ->unique(fn (string $name) => self::slugFor($name))
            ->map(fn (string $name) => self::named($name)->id)
            ->values()
            ->all();
    }

    public static function clean(string $name): string
    {
        return Str::limit(trim((string) preg_replace('/\s+/u', ' ', strip_tags($name))), self::MAX_LENGTH, '');
    }

    public static function slugFor(string $name): string
    {
        return Str::slug($name, '-', 'de');
    }
}
