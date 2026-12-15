<?php

namespace App\Mail;

use App\Models\Candidate;
use App\Models\JobRole;
use App\Support\Account\AccountUrls;
use App\Support\Email\EmailTemplateKey;
use Illuminate\Mail\Mailables\Headers;
use Illuminate\Support\Facades\URL;

/**
 * "New roles that match your profile" (Phase 11): one email per candidate
 * and run of `talent:job-alerts`, listing every new role that matches.
 *
 * {roles} keeps its line breaks and its links are clickable. The email
 * carries a List-Unsubscribe header and a link that switches job alerts off
 * without logging in (App\Http\Controllers\JobAlertUnsubscribeController).
 */
class JobAlertMail extends TemplatedMail
{
    /** @param  list<int>  $roleIds */
    public function __construct(
        public Candidate $candidate,
        public array $roleIds,
    ) {}

    public function templateKey(): EmailTemplateKey
    {
        return EmailTemplateKey::JobAlert;
    }

    protected function placeholderValues(): array
    {
        $locale = $this->mailLocale();

        $roles = JobRole::query()
            ->whereKey($this->roleIds)
            ->orderByDesc('published_at')
            ->get()
            ->map(fn (JobRole $role) => trim($role->translated('title', $locale).' ('.$role->location($locale).')')."\n".$role->publicUrl($locale))
            ->implode("\n\n");

        return [
            'first_name' => $this->candidate->firstName(),
            'roles' => $roles,
            'alerts_link' => AccountUrls::to('account_alerts', [], $locale),
            'unsubscribe_link' => self::unsubscribeUrlFor($this->candidate),
        ];
    }

    protected function richPlaceholders(): array
    {
        return ['roles', 'alerts_link', 'unsubscribe_link'];
    }

    protected function buttonUrl(): ?string
    {
        $locale = $this->mailLocale();

        return url($locale.'/'.trans('routes.careers', [], $locale));
    }

    public function headers(): Headers
    {
        return new Headers(text: [
            'List-Unsubscribe' => '<'.self::unsubscribeUrlFor($this->candidate).'>',
        ]);
    }

    /** Switches job alerts off without logging in (signed, does not expire). */
    public static function unsubscribeUrlFor(Candidate $candidate): string
    {
        return URL::signedRoute('talent.job-alerts', ['candidate' => $candidate->getKey()]);
    }
}
