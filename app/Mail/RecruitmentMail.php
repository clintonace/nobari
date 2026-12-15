<?php

namespace App\Mail;

use App\Models\Application;
use App\Models\Candidate;
use App\Settings\SiteSettings;
use App\Support\ContactTopic;
use App\Support\Email\EmailTemplateKey;

/**
 * The emails staff send from the recruitment board and lists: shortlisted,
 * assessment or interview invitation, and the outcomes. In the candidate's
 * language, from the editable template; {message} is what the recruiter typed
 * (date, place, what to prepare): its line breaks are kept and its web
 * addresses become links. Replies go to the Talent Network address.
 */
class RecruitmentMail extends TemplatedMail
{
    public function __construct(
        public Candidate $candidate,
        public ?Application $application,
        public EmailTemplateKey $key,
        public string $message = '',
    ) {}

    public function templateKey(): EmailTemplateKey
    {
        return $this->key;
    }

    protected function placeholderValues(): array
    {
        $locale = $this->mailLocale();

        return [
            'first_name' => $this->candidate->firstName(),
            'role_title' => $this->application?->titleFor($locale) ?? $this->candidate->roleTitleFor($locale),
            'message' => trim($this->message),
        ];
    }

    protected function richPlaceholders(): array
    {
        return ['message'];
    }

    protected function replyToAddress(): ?string
    {
        return app(SiteSettings::class)->routingEmailFor(ContactTopic::TalentNetwork);
    }

    /** Only "kept in the Talent Network" has a button: the open roles. */
    protected function buttonUrl(): ?string
    {
        if (! $this->key->hasButton()) {
            return null;
        }

        $locale = $this->mailLocale();

        return url($locale.'/'.trans('routes.careers', [], $locale));
    }
}
