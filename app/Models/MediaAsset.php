<?php

namespace App\Models;

use App\Support\PageCache;
use Illuminate\Database\Eloquent\Model;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\Translatable\HasTranslations;

/**
 * One image in the media library.
 *
 * The uploaded original is kept; the site only ever serves compressed
 * variants: AVIF and WebP at three widths (for <picture> srcset), a
 * 1200×630 JPEG for social share previews, and a small admin thumbnail.
 * Variants are generated on the queue (docker compose restart queue after
 * changing them) and regenerated with: php artisan media-library:regenerate
 */
class MediaAsset extends Model implements HasMedia
{
    use HasTranslations;
    use InteractsWithMedia;

    public const COLLECTION = 'image';

    /** srcset widths, in pixels. */
    public const WIDTHS = [480, 960, 1600];

    /** Output formats and their quality, preferred first. */
    public const FORMATS = ['avif' => 50, 'webp' => 75];

    /**
     * The formats this server can encode. AVIF needs GD built with libavif
     * (docker/php/Dockerfile); without it images are served as WebP only.
     *
     * @return array<string, int>
     */
    public static function formats(): array
    {
        return array_filter(
            self::FORMATS,
            fn (string $format) => $format !== 'avif' || function_exists('imageavif'),
            ARRAY_FILTER_USE_KEY,
        );
    }

    protected $fillable = [
        'title',
        'alt',
    ];

    /** @var list<string> */
    public array $translatable = ['alt'];

    protected static function booted(): void
    {
        static::saved(fn () => PageCache::flush());
        static::deleted(fn () => PageCache::flush());
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection(self::COLLECTION)
            ->singleFile()
            ->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp', 'image/avif', 'image/gif']);
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        foreach (self::formats() as $format => $quality) {
            foreach (self::WIDTHS as $width) {
                $this->addMediaConversion(self::conversionName($format, $width))
                    ->format($format)
                    ->quality($quality)
                    ->fit(Fit::Max, $width, $width * 4)
                    ->performOnCollections(self::COLLECTION);
            }
        }

        $this->addMediaConversion('og')
            ->format('jpg')
            ->quality(82)
            ->fit(Fit::Crop, 1200, 630)
            ->performOnCollections(self::COLLECTION);

        $this->addMediaConversion('thumb')
            ->format('webp')
            ->quality(70)
            ->fit(Fit::Crop, 320, 240)
            ->performOnCollections(self::COLLECTION)
            ->nonQueued();
    }

    public static function conversionName(string $format, int $width): string
    {
        return "{$format}-{$width}";
    }

    public function image(): ?Media
    {
        return $this->getFirstMedia(self::COLLECTION);
    }

    /** Intrinsic size of the original, stored by App\Listeners\StoreImageDimensions. */
    public function width(): ?int
    {
        return $this->image()?->getCustomProperty('width');
    }

    public function height(): ?int
    {
        return $this->image()?->getCustomProperty('height');
    }

    /** Absolute URL of the 1200×630 share image, or null while it is still being generated. */
    public function shareImageUrl(): ?string
    {
        $media = $this->image();

        return $media?->hasGeneratedConversion('og') ? $media->getFullUrl('og') : null;
    }

    public function thumbnailUrl(): ?string
    {
        $media = $this->image();

        if (! $media) {
            return null;
        }

        return $media->hasGeneratedConversion('thumb') ? $media->getUrl('thumb') : $media->getUrl();
    }
}
