<?php

namespace App\Console\Commands;

use App\Jobs\IndexCvTextJob;
use App\Models\Candidate;
use Illuminate\Console\Command;

/**
 * Reads the CVs of candidates whose CV is not in the search yet (CVs from
 * before Phase 8), or of every candidate with --all. Runs here, not on the
 * queue, so it can say how many it did. New CVs are indexed automatically.
 */
class IndexCandidateCvs extends Command
{
    protected $signature = 'candidates:index-cvs {--all : Read every CV again, not only those never read}';

    protected $description = 'Read candidate CVs into the admin full-text search';

    public function handle(): int
    {
        $query = Candidate::query()->whereNotNull('cv_path')->whereNull('anonymised_at');

        if (! $this->option('all')) {
            $query->whereNull('cv_indexed_at');
        }

        $count = 0;

        $query->select('id')->eachById(function (Candidate $candidate) use (&$count) {
            IndexCvTextJob::dispatchSync($candidate->getKey());
            $count++;
        });

        $this->components->info(trans_choice('{0} No CVs to read.|{1} Read :count CV.|[2,*] Read :count CVs.', $count, ['count' => $count]));

        return self::SUCCESS;
    }
}
