<?php

namespace App\Support\Careers;

enum EngagementType: string
{
    use HasPublicLabels;

    case FullTime = 'full_time';
    case PartTime = 'part_time';
    case Contract = 'contract';
    case Temporary = 'temporary';
    case Internship = 'internship';

    protected static function labelKey(): string
    {
        return 'careers.engagement_types';
    }

    /** schema.org JobPosting employmentType. */
    public function schemaOrg(): string
    {
        return match ($this) {
            self::FullTime => 'FULL_TIME',
            self::PartTime => 'PART_TIME',
            self::Contract => 'CONTRACTOR',
            self::Temporary => 'TEMPORARY',
            self::Internship => 'INTERN',
        };
    }
}
