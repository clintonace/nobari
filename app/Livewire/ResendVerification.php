<?php

namespace App\Livewire;

use App\Models\Candidate;
use App\Services\TalentRegistrar;
use App\Support\Talent\RegistrationOutcome;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Component;

/**
 * "Resend the email" on the Talent Network thanks page.
 *
 * Shown only to the visitor who just submitted the form: the submission is in
 * the server session (TalentRegistration::RESEND_SESSION), never in the page.
 * The same "sent again" message shows whether or not an email went out (an
 * address that is already confirmed gets none), so the page never reveals
 * what an address holds.
 *
 * Limits (config/talent.php, talent.resend): one email per cooldown_seconds,
 * and attempts per decay_seconds, per profile and per IP address.
 */
class ResendVerification extends Component
{
    /** '', 'sent', 'wait' or 'limit'. */
    public string $status = '';

    public int $seconds = 0;

    public function resend(TalentRegistrar $registrar): void
    {
        $submission = $this->submission();

        if ($submission === null) {
            return;
        }

        [$candidateId, $outcome] = $submission;
        $config = config('talent.resend');
        $cooldownKey = "talent-resend-cooldown:{$candidateId}";
        $limitKeys = ["talent-resend:{$candidateId}", 'talent-resend-ip:'.request()->ip()];

        foreach ($limitKeys as $key) {
            if (RateLimiter::tooManyAttempts($key, (int) $config['attempts'])) {
                $this->show('limit', RateLimiter::availableIn($key));

                return;
            }
        }

        if (RateLimiter::tooManyAttempts($cooldownKey, 1)) {
            $this->show('wait', RateLimiter::availableIn($cooldownKey));

            return;
        }

        RateLimiter::hit($cooldownKey, (int) $config['cooldown_seconds']);

        foreach ($limitKeys as $key) {
            RateLimiter::hit($key, (int) $config['decay_seconds']);
        }

        $candidate = Candidate::query()->find($candidateId);

        if ($candidate !== null) {
            $registrar->resendVerification($candidate, $outcome);
        }

        $this->show('sent');
    }

    public function render(): View
    {
        return view('livewire.resend-verification', [
            'available' => $this->submission() !== null,
        ]);
    }

    /** @return array{0: int, 1: RegistrationOutcome}|null */
    private function submission(): ?array
    {
        $submission = session(TalentRegistration::RESEND_SESSION);
        $outcome = RegistrationOutcome::tryFrom((string) ($submission['outcome'] ?? ''));

        if (! is_int($submission['candidate'] ?? null) || $outcome === null) {
            return null;
        }

        return [$submission['candidate'], $outcome];
    }

    private function show(string $status, int $seconds = 0): void
    {
        $this->status = $status;
        $this->seconds = $seconds;
    }
}
