<?php

namespace App\Support\Talent;

/**
 * - Application: assess the candidate for one role (kept config('talent.consent.application_months')).
 * - TalentPool: keep the profile and contact the candidate about future roles
 *   (config('talent.consent.talent_pool_months')).
 */
enum ConsentType: string
{
    case Application = 'application';
    case TalentPool = 'talent_pool';

    public function label(): string
    {
        return __("admin.candidates.consent_types.{$this->value}");
    }

    public function months(): int
    {
        return (int) config("talent.consent.{$this->value}_months");
    }
}
