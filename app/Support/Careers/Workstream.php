<?php

namespace App\Support\Careers;

/** The four areas from What We Do. Values appear in filter URLs (?workstream=ai). */
enum Workstream: string
{
    use HasPublicLabels;

    case DataManagement = 'data_management';
    case DataAnalysis = 'data_analysis';
    case DigitalSolutions = 'digital_solutions';
    case ArtificialIntelligence = 'ai';

    protected static function labelKey(): string
    {
        return 'careers.workstreams';
    }
}
