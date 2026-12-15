<?php

namespace App\Console\Commands;

use App\Support\Talent\SavedCvScan;
use Illuminate\Console\Command;

/**
 * Deletes scans of saved CVs whose CV file is gone (Phase 11 addition). A
 * scan is normally deleted with its CV; this catches any left behind. Runs
 * daily (routes/console.php).
 */
class PruneCvScans extends Command
{
    protected $signature = 'cv:prune-scans';

    protected $description = 'Delete scans of CVs that no longer exist';

    public function handle(): int
    {
        $deleted = SavedCvScan::prune();

        $this->components->info(trans_choice('{0} No CV scans to delete.|{1} Deleted :count CV scan.|[2,*] Deleted :count CV scans.', $deleted, ['count' => $deleted]));

        return self::SUCCESS;
    }
}
