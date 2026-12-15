<?php

namespace App\Support\Talent;

/**
 * A candidate profile is Pending until the email address is confirmed through
 * the signed link, then Active. Only active profiles count as registered.
 * Anonymised (Phase 8): every consent ended, so the personal data was removed
 * and only anonymous facts (skills, statuses) remain for statistics.
 */
enum CandidateStatus: string
{
    case Pending = 'pending';
    case Active = 'active';
    case Anonymised = 'anonymised';

    public function label(): string
    {
        return __("talent.candidate_status.{$this->value}");
    }

    public function color(): string
    {
        return match ($this) {
            self::Active => 'success',
            self::Pending => 'warning',
            self::Anonymised => 'gray',
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $status) => [$status->value => $status->label()])->all();
    }
}
