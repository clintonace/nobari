<?php

namespace App\Support\Account;

use App\Support\Talent\ApplicationStatus;

/**
 * What a candidate sees about an application on their dashboard (Phase 11):
 * plain, friendly stages mapped from the recruiters' internal statuses
 * (ApplicationStatus), so internal steps and wording stay internal.
 *
 * Labels and explanations: lang/{locale}/account.php → progress.{stage}.
 * The bar and history on "My applications": ApplicationJourney.
 */
enum ApplicationProgress: string
{
    case Received = 'received';
    case InReview = 'in_review';
    case Shortlisted = 'shortlisted';
    case Assessment = 'assessment';
    case Interview = 'interview';
    case Offer = 'offer';
    case Closed = 'closed';
    case TalentPool = 'talent_pool';
    case Withdrawn = 'withdrawn';

    public static function for(ApplicationStatus $status): self
    {
        return match ($status) {
            ApplicationStatus::New, ApplicationStatus::Received => self::Received,
            ApplicationStatus::UnderReview => self::InReview,
            ApplicationStatus::Shortlisted => self::Shortlisted,
            ApplicationStatus::Assessment => self::Assessment,
            ApplicationStatus::Interview => self::Interview,
            ApplicationStatus::Selected => self::Offer,
            ApplicationStatus::NotSelected => self::Closed,
            ApplicationStatus::TalentPool => self::TalentPool,
            ApplicationStatus::Withdrawn => self::Withdrawn,
        };
    }

    public function label(?string $locale = null): string
    {
        return __("account.progress.{$this->value}.label", [], $locale);
    }

    public function explanation(?string $locale = null): string
    {
        return __("account.progress.{$this->value}.text", [], $locale);
    }

    public function isActive(): bool
    {
        return in_array($this, [self::Received, self::InReview, self::Shortlisted, self::Assessment, self::Interview], true);
    }

    /** Badge style: accent for good news, muted for ended. */
    public function tone(): string
    {
        return match ($this) {
            self::Offer, self::Shortlisted, self::Interview, self::Assessment => 'accent',
            self::Closed, self::Withdrawn => 'muted',
            default => 'neutral',
        };
    }
}
