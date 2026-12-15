<?php

namespace App\Models;

use App\Models\Concerns\HasTranslationReview;
use App\Support\Locales;
use App\Support\PageCache;
use App\Support\PageStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Translatable\HasTranslations;

/**
 * A CMS page. `key` is the route name it belongs to (home, about, ...).
 *
 * `sections` holds the page body as a list of blocks per language:
 *   {"en": [{"type": "hero", "data": {...}}, ...], "de": [...]}
 * Each block type has a view in resources/views/blocks/{type}.blade.php
 * and a form in App\Filament\Resources\Pages\Schemas\PageBlocks.
 *
 * @property string $key
 * @property PageStatus $status
 * @property Carbon|null $published_at
 * @property array<string, mixed>|null $translation_reviews
 */
class Page extends Model
{
    use HasTranslationReview;
    use HasTranslations;
    use LogsActivity;

    protected $fillable = [
        'key',
        'title',
        'sections',
        'meta_title',
        'meta_description',
        'share_image_id',
        'status',
        'published_at',
    ];

    /** @var list<string> */
    public array $translatable = [
        'title',
        'sections',
        'meta_title',
        'meta_description',
    ];

    protected function casts(): array
    {
        return [
            'status' => PageStatus::class,
            'published_at' => 'datetime',
            'translation_reviews' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Page $page) {
            if ($page->status === PageStatus::Published && $page->published_at === null) {
                $page->published_at = now();
            }
        });

        static::saved(fn () => PageCache::flush());
        static::deleted(fn () => PageCache::flush());
    }

    public function requiredTranslatableAttributes(): array
    {
        return ['title', 'meta_title', 'meta_description', 'sections'];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('content')
            ->logOnly(['title', 'sections', 'meta_title', 'meta_description', 'share_image_id', 'status', 'published_at'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    public function shareImage(): BelongsTo
    {
        return $this->belongsTo(MediaAsset::class, 'share_image_id');
    }

    /** Published, and the publish date (if any) has passed. */
    public function scopeLive(Builder $query): void
    {
        $query->where('status', PageStatus::Published)
            ->where(fn (Builder $query) => $query->whereNull('published_at')->orWhere('published_at', '<=', now()));
    }

    public function isLive(): bool
    {
        return $this->status === PageStatus::Published
            && ($this->published_at === null || $this->published_at->lte(now()));
    }

    /**
     * The page body for a language. Falls back to English as a whole when the
     * translation has no blocks yet, so a page never renders half-translated
     * structure.
     *
     * @return list<array{type: string, data: array<string, mixed>}>
     */
    public function blocks(?string $locale = null): array
    {
        $locale ??= app()->getLocale();

        $blocks = $this->getTranslation('sections', $locale, false);

        if (! is_array($blocks) || $blocks === []) {
            $blocks = $this->getTranslation('sections', Locales::source(), false);
        }

        return array_values(array_filter(
            is_array($blocks) ? $blocks : [],
            fn ($block) => is_array($block) && isset($block['type']),
        ));
    }

    /**
     * Public URL of this page in a language, e.g. /de/ueber-uns. Built from
     * lang/{locale}/routes.php so it works from the admin too, where the
     * routes are not registered with a language prefix.
     */
    public function publicUrl(string $locale): string
    {
        if ($this->key === 'home') {
            return url($locale);
        }

        return url($locale.'/'.trans("routes.{$this->key}", [], $locale));
    }

    public function hasBlock(string $type, ?string $locale = null): bool
    {
        return collect($this->blocks($locale))->contains('type', $type);
    }
}
