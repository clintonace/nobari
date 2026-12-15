<?php

namespace App\Models;

use App\Support\Countries;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One academic qualification of a candidate (Phase 11 addition).
 * Written by App\Services\Talent\CandidateBackground.
 */
class CandidateEducation extends Model
{
    protected $table = 'candidate_educations';

    protected $fillable = [
        'qualification',
        'field_of_study',
        'institution',
        'country',
        'start_year',
        'end_year',
        'position',
    ];

    protected function casts(): array
    {
        return [
            'start_year' => 'integer',
            'end_year' => 'integer',
            'position' => 'integer',
        ];
    }

    public function candidate(): BelongsTo
    {
        return $this->belongsTo(Candidate::class);
    }

    /** "2016 – 2020", "2019 –", "– 2020" or null. */
    public function period(): ?string
    {
        if ($this->start_year === null && $this->end_year === null) {
            return null;
        }

        return trim(($this->start_year ?? '').' – '.($this->end_year ?? ''));
    }

    public function countryName(?string $locale = null): ?string
    {
        return $this->country ? Countries::name($this->country, $locale) : null;
    }
}
