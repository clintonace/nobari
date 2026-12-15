<?php

namespace App\Support\Careers;

enum WorkArrangement: string
{
    use HasPublicLabels;

    case Remote = 'remote';
    case Hybrid = 'hybrid';
    case OnSite = 'on_site';

    protected static function labelKey(): string
    {
        return 'careers.arrangements';
    }
}
