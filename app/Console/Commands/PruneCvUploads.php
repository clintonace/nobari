<?php

namespace App\Console\Commands;

use App\Support\Talent\TemporaryCv;
use Illuminate\Console\Command;

/**
 * Deletes CVs uploaded for autofill whose form was never submitted. Runs
 * hourly (routes/console.php); submitted CVs were already moved to the
 * private "cvs" disk.
 */
class PruneCvUploads extends Command
{
    protected $signature = 'cv:prune-uploads {--hours= : Delete uploads older than this many hours (default: talent.autofill.keep_hours)}';

    protected $description = 'Delete CV autofill uploads older than 24 hours';

    public function handle(): int
    {
        $hours = max(1, (int) ($this->option('hours') ?? config('talent.autofill.keep_hours')));
        $deleted = TemporaryCv::prune($hours);

        $this->components->info(trans_choice('{0} No CV uploads to delete.|{1} Deleted :count CV upload.|[2,*] Deleted :count CV uploads.', $deleted, ['count' => $deleted]));

        return self::SUCCESS;
    }
}
