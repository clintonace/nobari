<?php

namespace App\Mail;

use App\Models\Candidate;
use App\Support\Account\AccountUrls;
use App\Support\Email\EmailTemplateKey;

/**
 * "Set your password" (Phase 11): the link to choose a password for the
 * candidate dashboard, for the first time or after forgetting it. Queued
 * through App\Services\EmailOutbox by Candidate::sendPasswordResetNotification.
 */
class CandidatePasswordResetMail extends TemplatedMail
{
    public function __construct(
        public Candidate $candidate,
        #[\SensitiveParameter] public string $token,
    ) {}

    public function templateKey(): EmailTemplateKey
    {
        return EmailTemplateKey::AccountPassword;
    }

    protected function placeholderValues(): array
    {
        return [
            'first_name' => $this->candidate->firstName(),
            'password_link' => $this->passwordUrl(),
            'link_minutes' => (string) config('auth.passwords.candidates.expire'),
        ];
    }

    protected function buttonUrl(): ?string
    {
        return $this->passwordUrl();
    }

    private function passwordUrl(): string
    {
        return self::urlFor($this->token, $this->candidate->email, $this->mailLocale());
    }

    /** The set-password page in $locale for a broker token. */
    public static function urlFor(#[\SensitiveParameter] string $token, string $email, string $locale): string
    {
        return AccountUrls::to('account_reset', ['token' => $token], $locale).'?'.http_build_query(['email' => $email]);
    }
}
