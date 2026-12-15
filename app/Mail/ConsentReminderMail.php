<?php

namespace App\Mail;

use App\Models\Consent;
use App\Settings\SiteSettings;
use App\Support\ContactTopic;
use App\Support\Email\EmailTemplateKey;
use Illuminate\Support\Facades\URL;

/**
 * "Your Talent Network profile will be deleted soon": sent by
 * `talent:consent-reminders` before the Talent Network consent ends. The
 * button (and {renew_link}) opens a page where the candidate can keep their
 * profile for another period; the link alone changes nothing.
 */
class ConsentReminderMail extends TemplatedMail
{
    public function __construct(public Consent $consent) {}

    public function templateKey(): EmailTemplateKey
    {
        return EmailTemplateKey::ConsentReminder;
    }

    protected function placeholderValues(): array
    {
        return [
            'first_name' => $this->consent->candidate->firstName(),
            'expiry_date' => $this->consent->expires_at
                ->clone()
                ->timezone(config('careers.timezone'))
                ->locale($this->mailLocale())
                ->isoFormat('LL'),
            'renew_link' => $this->renewUrl(),
            'months' => (string) config('talent.consent.talent_pool_months'),
        ];
    }

    protected function replyToAddress(): ?string
    {
        return app(SiteSettings::class)->routingEmailFor(ContactTopic::TalentNetwork);
    }

    protected function buttonUrl(): ?string
    {
        return $this->renewUrl();
    }

    private ?string $renewUrl = null;

    private function renewUrl(): string
    {
        return $this->renewUrl ??= self::renewUrlFor($this->consent);
    }

    public static function renewUrlFor(Consent $consent): string
    {
        return URL::temporarySignedRoute(
            'talent.consent',
            now()->addDays((int) config('talent.recruitment.renew_link_days')),
            ['consent' => $consent->getKey()],
        );
    }
}
