<?php

namespace App\Support\Talent;

use App\Support\Careers\HasPublicLabels;

/**
 * The candidate's German (Phase 11), on the CEFR scale, set on the dashboard.
 * Labels: lang/{locale}/account.php → german_levels.
 */
enum GermanLevel: string
{
    use HasPublicLabels;

    case None = 'none';
    case A1 = 'a1';
    case A2 = 'a2';
    case B1 = 'b1';
    case B2 = 'b2';
    case C1 = 'c1';
    case C2 = 'c2';
    case Native = 'native';

    protected static function labelKey(): string
    {
        return 'account.german_levels';
    }
}
