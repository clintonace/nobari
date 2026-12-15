<?php

namespace App\Mail;

use App\Models\Candidate;
use App\Support\Email\EmailTemplateKey;

/**
 * "We have received your details": sent once the candidate has confirmed
 * their email address (a profile, or an update to one, is then real).
 * In the candidate's language; the button goes to the open roles.
 */
class CandidateAcknowledgementMail extends TemplatedMail
{
    public function __construct(public Candidate $candidate) {}

    public function templateKey(): EmailTemplateKey
    {
        return EmailTemplateKey::CandidateAcknowledgement;
    }

    protected function placeholderValues(): array
    {
        return [
            'first_name' => $this->candidate->firstName(),
            'role_title' => $this->candidate->roleTitleFor($this->mailLocale()),
        ];
    }

    protected function buttonUrl(): ?string
    {
        $locale = $this->mailLocale();

        return url($locale.'/'.trans('routes.careers', [], $locale));
    }
}
