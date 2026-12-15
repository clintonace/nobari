<?php

namespace App\Support\Talent;

use App\Support\Careers\HasPublicLabels;

/** How a candidate wants to work: a role's work arrangement, or open to any. */
enum WorkPreference: string
{
    use HasPublicLabels;

    case Remote = 'remote';
    case Hybrid = 'hybrid';
    case OnSite = 'on_site';
    case Any = 'any';

    protected static function labelKey(): string
    {
        return 'talent.work_preferences';
    }
}
