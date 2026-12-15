<?php

namespace App\Console\Commands;

use App\Support\PageCache;
use Illuminate\Console\Command;

/**
 * Clears the full-page cache of public CMS pages. Saving content in the
 * admin does this automatically; run it after deploying template changes.
 */
class ClearPageCache extends Command
{
    protected $signature = 'page-cache:clear';

    protected $description = 'Clear the full-page cache of public CMS pages';

    public function handle(): int
    {
        PageCache::store()->flush();

        $this->components->info('Page cache cleared.');

        return self::SUCCESS;
    }
}
