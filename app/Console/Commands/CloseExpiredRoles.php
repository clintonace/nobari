<?php

namespace App\Console\Commands;

use App\Models\JobRole;
use App\Support\Careers\JobStatus;
use Illuminate\Console\Command;

/**
 * Closes published roles whose deadline day has ended (in config('careers.timezone')).
 * Scheduled every minute in routes/console.php (one indexed query). Closed roles keep their page, which
 * then says the role is closed.
 */
class CloseExpiredRoles extends Command
{
    protected $signature = 'roles:close-expired';

    protected $description = 'Close published job roles whose application deadline has passed';

    public function handle(): int
    {
        $closed = 0;

        JobRole::query()->expired()->each(function (JobRole $role) use (&$closed) {
            $role->update(['status' => JobStatus::Closed]);
            $closed++;
        });

        $this->components->info(trans_choice('{0} No roles to close.|{1} Closed :count role.|[2,*] Closed :count roles.', $closed, ['count' => $closed]));

        return self::SUCCESS;
    }
}
