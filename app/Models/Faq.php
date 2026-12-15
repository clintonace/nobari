<?php

namespace App\Models;

use App\Models\Concerns\HasTranslationReview;
use App\Support\PageCache;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Translatable\HasTranslations;

/**
 * @property int $sort_order
 * @property bool $is_published
 * @property array<string, mixed>|null $translation_reviews
 */
class Faq extends Model
{
    use HasTranslationReview;
    use HasTranslations;
    use LogsActivity;

    protected $fillable = [
        'question',
        'answer',
        'sort_order',
        'is_published',
    ];

    /** @var list<string> */
    public array $translatable = [
        'question',
        'answer',
    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'is_published' => 'boolean',
            'translation_reviews' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Faq $faq) {
            if (! $faq->sort_order) {
                $faq->sort_order = (int) static::query()->max('sort_order') + 1;
            }
        });

        static::saved(fn () => PageCache::flush());
        static::deleted(fn () => PageCache::flush());
    }

    public function requiredTranslatableAttributes(): array
    {
        return ['question', 'answer'];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('content')
            ->logOnly(['question', 'answer', 'sort_order', 'is_published'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    /** Published FAQs in display order. */
    public function scopeForDisplay(Builder $query): void
    {
        $query->where('is_published', true)->orderBy('sort_order')->orderBy('id');
    }
}
