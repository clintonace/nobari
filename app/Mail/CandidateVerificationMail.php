<?php

namespace App\Mail;

use App\Models\Candidate;
use App\Support\Email\EmailTemplateKey;
use App\Support\Talent\RegistrationOutcome;
use Illuminate\Support\Facades\URL;

/**
 * "Confirm your email": the signed link that activates a Talent Network
 * profile, or applies a new submission to an existing one. Text from the
 * editable templates talent_verification_new / talent_verification_existing,
 * sent in the language chosen in the form.
 *
 * The link is created when the email is sent and works for
 * config('talent.verification_days') days.
 */
class CandidateVerificationMail extends TemplatedMail
{
    public function __construct(
        public Candidate $candidate,
        public RegistrationOutcome $outcome,
    ) {}

    public function templateKey(): EmailTemplateKey
    {
        return $this->outcome === RegistrationOutcome::Created
            ? EmailTemplateKey::TalentVerificationNew
            : EmailTemplateKey::TalentVerificationExisting;
    }

    protected function placeholderValues(): array
    {
        return [
            'first_name' => $this->candidate->firstName(),
            'verify_link' => $this->link(),
            'link_days' => (string) (int) config('talent.verification_days'),
        ];
    }

    protected function buttonUrl(): ?string
    {
        return $this->link();
    }

    /** The signed link (outside the /en and /de routes, so it works from the queue). */
    public static function url(Candidate $candidate): string
    {
        return URL::temporarySignedRoute(
            'talent.verify',
            now()->addDays((int) config('talent.verification_days')),
            ['candidate' => $candidate->getKey(), 'hash' => $candidate->verificationHash()],
        );
    }

    private ?string $link = null;

    private function link(): string
    {
        return $this->link ??= self::url($this->candidate);
    }
}
