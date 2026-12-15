<?php

namespace App\Support\Talent;

use App\Support\Careers\HasPublicLabels;

enum Availability: string
{
    use HasPublicLabels;

    case Immediately = 'immediately';
    case TwoWeeks = 'two_weeks';
    case OneMonth = 'one_month';
    case ThreeMonths = 'three_months';
    case Later = 'later';

    protected static function labelKey(): string
    {
        return 'talent.availability_options';
    }
}
