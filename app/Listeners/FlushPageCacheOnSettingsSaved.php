<?php

namespace App\Listeners;

use App\Support\PageCache;
use Spatie\LaravelSettings\Events\SettingsSaved;

/**
 * Contact details and social links from Settings appear in the footer of
 * every cached page, so saving Settings clears the page cache.
 * Registered by event discovery.
 */
class FlushPageCacheOnSettingsSaved
{
    public function handle(SettingsSaved $event): void
    {
        PageCache::flush();
    }
}
