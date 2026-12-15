<?php

namespace App\Mail;

use App\Filament\Resources\Candidates\CandidateResource;
use App\Models\Candidate;
use App\Support\Email\EmailTemplateKey;

/**
 * "New submission": tells the recruitment team (the Talent Network routing
 * email in Admin → Settings) that a candidate has confirmed their email.
 * Sent in English, the team's working language. Unconfirmed submissions do
 * not trigger it, so spam never reaches the team.
 */
class RecruiterAlertMail extends TemplatedMail
{
    public function __construct(public Candidate $candidate) {}

    public function templateKey(): EmailTemplateKey
    {
        return EmailTemplateKey::RecruiterAlert;
    }

    protected function placeholderValues(): array
    {
        return [
            'candidate_name' => $this->candidate->name,
            'candidate_email' => $this->candidate->email,
            'role_title' => $this->candidate->roleTitleFor($this->mailLocale()),
            'admin_link' => $this->adminLink(),
        ];
    }

    protected function buttonUrl(): ?string
    {
        return $this->adminLink();
    }

    private function adminLink(): string
    {
        return CandidateResource::getUrl('view', ['record' => $this->candidate], panel: 'admin');
    }
}
