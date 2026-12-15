<?php

namespace App\Console\Commands;

use App\Mail\JobAlertMail;
use App\Models\Candidate;
use App\Models\JobRole;
use App\Services\Account\JobAlertMatcher;
use App\Services\EmailOutbox;
use Illuminate\Console\Command;

/**
 * Job alerts (Phase 11): emails candidates who switched job alerts on about
 * newly published roles that match their main field or skills
 * (App\Services\Account\JobAlertMatcher).
 *
 * One email per candidate and run, listing every matching role. Each role is
 * announced once: afterwards it is marked (job_roles.alerts_sent_at). Runs
 * hourly from the scheduler (routes/console.php).
 */
class SendJobAlerts extends Command
{
    protected $signature = 'talent:job-alerts';

    protected $description = 'Email candidates with job alerts about new roles that match their profile';

    public function handle(JobAlertMatcher $matcher, EmailOutbox $outbox): int
    {
        $roles = JobAlertMatcher::newRoles()->get();

        if ($roles->isEmpty()) {
            $this->info('No new roles.');

            return self::SUCCESS;
        }

        $sent = 0;

        JobAlertMatcher::subscribers()
            ->with('skills')
            ->chunkById(200, function ($candidates) use ($matcher, $outbox, $roles, &$sent) {
                foreach ($candidates as $candidate) {
                    /** @var Candidate $candidate */
                    $ids = $matcher->matching($candidate, $roles);

                    if ($ids === []) {
                        continue;
                    }

                    $outbox->queue(new JobAlertMail($candidate, $ids), $candidate->email, $candidate->preferred_locale ?: config('app.fallback_locale'), $candidate);
                    $sent++;
                }
            });

        // Not through the model: a marker, not a change to log.
        JobRole::query()->whereKey($roles->modelKeys())->toBase()->update(['alerts_sent_at' => now()]);

        $this->info("{$roles->count()} new role(s), {$sent} job alert email(s) queued.");

        return self::SUCCESS;
    }
}
