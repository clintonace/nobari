<?php

namespace App\Support\Talent;

use App\Support\Careers\HasPublicLabels;

enum ExperienceLevel: string
{
    use HasPublicLabels;

    case Student = 'student';
    case Entry = 'entry';
    case Junior = 'junior';
    case Mid = 'mid';
    case Senior = 'senior';
    case Lead = 'lead';

    protected static function labelKey(): string
    {
        return 'talent.experience_levels';
    }
}
