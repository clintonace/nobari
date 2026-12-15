<?php

namespace App\Support\Talent;

use App\Support\Careers\HasPublicLabels;

/** The candidate's main field: NOBARI's four workstreams, or something else. */
enum Discipline: string
{
    use HasPublicLabels;

    case DataManagement = 'data_management';
    case DataAnalysis = 'data_analysis';
    case DigitalSolutions = 'digital_solutions';
    case ArtificialIntelligence = 'ai';
    case Other = 'other';

    protected static function labelKey(): string
    {
        return 'talent.disciplines';
    }
}
