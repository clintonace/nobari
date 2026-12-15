<?php

namespace App\Console\Commands;

use App\Models\Candidate;
use App\Services\Recruitment\Anonymiser;
use Illuminate\Console\Command;

/**
 * Anonymises candidates whose consents have all ended or been withdrawn and
 * who are not in a selection right now (see App\Services\Recruitment\Anonymiser).
 * Runs daily (routes/console.php). --dry-run only counts them.
 */
class AnonymiseExpiredCandidates extends Command
{
    protected $signature = 'talent:anonymise-expired {--dry-run : Count the candidates without changing anything}';

    protected $description = 'Anonymise candidates whose consent has ended';

    public function handle(Anonymiser $anonymiser): int
    {
        if ($this->option('dry-run')) {
            $count = Anonymiser::expired()->count();
            $this->components->info(trans_choice('{0} No candidates to anonymise.|{1} :count candidate would be anonymised.|[2,*] :count candidates would be anonymised.', $count, ['count' => $count]));

            return self::SUCCESS;
        }

        $count = 0;

        Anonymiser::expired()->eachById(function (Candidate $candidate) use ($anonymiser, &$count) {
            $anonymiser->anonymise($candidate);
            $count++;
        });

        $this->components->info(trans_choice('{0} No candidates to anonymise.|{1} Anonymised :count candidate.|[2,*] Anonymised :count candidates.', $count, ['count' => $count]));

        return self::SUCCESS;
    }
}
