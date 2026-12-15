<?php

namespace App\Support\Talent;

use App\Support\Email\EmailTemplateKey;

/**
 * The recruitment pipeline (managed in the admin from Phase 8), in board order.
 * New applications start as New and become Received once the candidate
 * has confirmed their email address; staff cannot move anything into or out
 * of New (see App\Services\Recruitment\Pipeline).
 */
enum ApplicationStatus: string
{
    case New = 'new';
    case Received = 'received';
    case UnderReview = 'under_review';
    case Shortlisted = 'shortlisted';
    case Assessment = 'assessment';
    case Interview = 'interview';
    case Selected = 'selected';
    case NotSelected = 'not_selected';
    case TalentPool = 'talent_pool';
    case Withdrawn = 'withdrawn';

    public function label(): string
    {
        return __("talent.application_status.{$this->value}");
    }

    /** Badge colour in the admin. */
    public function color(): string
    {
        return match ($this) {
            self::New => 'gray',
            self::Received => 'info',
            self::UnderReview, self::Shortlisted, self::Assessment, self::Interview => 'warning',
            self::Selected => 'success',
            self::NotSelected, self::Withdrawn => 'danger',
            self::TalentPool => 'primary',
        };
    }

    /** Statuses staff can move an application to: all but New. */
    public static function choosable(): array
    {
        return array_values(array_filter(self::cases(), fn (self $status) => $status !== self::New));
    }

    /** A selection is going on: the profile is not anonymised while one is. */
    public function isInProgress(): bool
    {
        return in_array($this, [self::UnderReview, self::Shortlisted, self::Assessment, self::Interview], true);
    }

    /** The email the board offers to send after moving an application here. */
    public function emailTemplate(): ?EmailTemplateKey
    {
        return match ($this) {
            self::Shortlisted => EmailTemplateKey::Shortlisted,
            self::Assessment => EmailTemplateKey::AssessmentInvitation,
            self::Interview => EmailTemplateKey::InterviewInvitation,
            self::Selected => EmailTemplateKey::OutcomeSelected,
            self::NotSelected => EmailTemplateKey::OutcomeNotSelected,
            self::TalentPool => EmailTemplateKey::OutcomeTalentPool,
            default => null,
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $status) => [$status->value => $status->label()])->all();
    }
}
