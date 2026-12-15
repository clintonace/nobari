<?php

namespace App\Console\Commands;

use App\Mail\ConsentReminderMail;
use App\Models\Consent;
use App\Services\EmailOutbox;
use App\Support\Talent\ConsentType;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;

/**
 * Emails candidates whose Talent Network consent ends within
 * talent.recruitment.reminder_days (30) days, once per consent, with a link
 * to keep their profile. Runs daily (routes/console.php).
 *
 * Only confirmed, not anonymised candidates, and only for their consent that
 * runs longest (a candidate who already renewed is not reminded of the old one).
 */
class SendConsentReminders extends Command
{
    protected $signature = 'talent:consent-reminders';

    protected $description = 'Email candidates whose Talent Network consent ends within 30 days';

    public function handle(EmailOutbox $outbox): int
    {
        $sent = 0;

        self::due()->with('candidate')->eachById(function (Consent $consent) use ($outbox, &$sent) {
            $candidate = $consent->candidate;

            $outbox->queue(new ConsentReminderMail($consent), $candidate->email, $candidate->preferred_locale, $candidate);
            $consent->forceFill(['reminder_sent_at' => now()])->save();
            $sent++;
        });

        $this->components->info(trans_choice('{0} No reminders to send.|{1} Sent :count reminder.|[2,*] Sent :count reminders.', $sent, ['count' => $sent]));

        return self::SUCCESS;
    }

    /** @return Builder<Consent> */
    public static function due(): Builder
    {
        return Consent::query()
            ->active()
            ->where('type', ConsentType::TalentPool)
            ->whereNull('reminder_sent_at')
            ->where('expires_at', '<=', now()->addDays((int) config('talent.recruitment.reminder_days')))
            ->whereHas('candidate', fn (Builder $query) => $query->whereNotNull('email_verified_at')->whereNull('anonymised_at'))
            ->whereNotExists(fn ($query) => $query
                ->from('consents as later')
                ->whereColumn('later.candidate_id', 'consents.candidate_id')
                ->where('later.type', ConsentType::TalentPool->value)
                ->whereNull('later.withdrawn_at')
                ->whereColumn('later.expires_at', '>', 'consents.expires_at'));
    }
}
