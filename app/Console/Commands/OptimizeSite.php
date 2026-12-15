<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

/**
 * Production caches (Phase 10), in place of `php artisan optimize`.
 *
 * `optimize` runs `route:cache`, which caches the routes of one language
 * only: the /de pages (translated slugs) would answer 404. This runs the
 * same caches with `route:trans:cache` (one route file per language, loaded
 * by AppServiceProvider), plus Filament's component and icon cache.
 *
 *   php artisan site:optimize          after every deploy
 *   php artisan site:optimize --clear  back to no caches (development)
 */
class OptimizeSite extends Command
{
    protected $signature = 'site:optimize {--clear : Remove the caches instead}';

    protected $description = 'Cache config, translated routes, views, events and Filament for production';

    public function handle(): int
    {
        $steps = $this->option('clear')
            ? ['optimize:clear', 'route:trans:clear', 'filament:optimize-clear']
            : ['config:cache', 'route:trans:cache', 'view:cache', 'event:cache', 'filament:optimize'];

        foreach ($steps as $step) {
            $this->components->task($step, fn () => $this->callSilently($step) === self::SUCCESS);
        }

        return self::SUCCESS;
    }
}
