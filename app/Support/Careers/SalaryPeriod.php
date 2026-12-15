<?php

namespace App\Support\Careers;

enum SalaryPeriod: string
{
    use HasPublicLabels;

    case Year = 'year';
    case Month = 'month';
    case Hour = 'hour';

    protected static function labelKey(): string
    {
        return 'careers.salary_periods';
    }

    /** schema.org QuantitativeValue unitText. */
    public function schemaOrg(): string
    {
        return strtoupper($this->value);
    }
}
