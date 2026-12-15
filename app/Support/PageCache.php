<?php

namespace App\Support;

use App\Models\JobRole;
use App\Models\Page;
use App\Support\Careers\JobStatus;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

/**
 * Full-page cache for public CMS pages. See config/page-cache.php and
 * App\Http\Middleware\CachePublicPage.
 */
final class PageCache
{
    public static function enabled(): bool
    {
        return (bool) config('page-cache.enabled');
    }

    public static function store(): Repository
    {
        return Cache::store(config('page-cache.store'));
    }

    /**
     * One entry per URL. The build manifest's timestamp is part of the key, so
     * `npm run build` (new asset file names) never serves stale HTML.
     */
    public static function key(Request $request): string
    {
        $build = @filemtime(public_path('build/manifest.json')) ?: 0;

        return 'page:'.sha1($build.'|'.$request->getSchemeAndHttpHost().$request->getPathInfo());
    }

    /**
     * Seconds to keep a page: the configured TTL, or less when something changes
     * sooner by itself: a page or role scheduled to go live, or a role reaching
     * the end of its deadline day (the homepage lists open roles).
     */
    public static function ttl(): int
    {
        $ttl = (int) config('page-cache.ttl');

        $moments = [
            Page::query()->where('status', PageStatus::Published)->where('published_at', '>', now())->min('published_at'),
            JobRole::query()->where('status', JobStatus::Published)->where('published_at', '>', now())->min('published_at'),
        ];

        $nextDeadline = JobRole::query()->listed()->whereNotNull('deadline')->min('deadline');

        if ($nextDeadline) {
            $moments[] = Carbon::parse($nextDeadline, config('careers.timezone'))->addDay()->startOfDay();
        }

        foreach (array_filter($moments) as $moment) {
            $ttl = min($ttl, max(1, (int) ceil(now()->diffInSeconds($moment))));
        }

        return max(1, $ttl);
    }

    public static function flush(): void
    {
        if (self::enabled()) {
            self::store()->flush();
        }
    }
}
