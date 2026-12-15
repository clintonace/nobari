<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One job in a candidate's work experience (Phase 11 addition).
 * Written by App\Services\Talent\CandidateBackground.
 */
class CandidateExperience extends Model
{
    protected $table = 'candidate_experiences';

    protected $fillable = [
        'job_title',
        'employer',
        'location',
        'started_on',
        'ended_on',
        'is_current',
        'description',
        'position',
    ];

    protected function casts(): array
    {
        return [
            'started_on' => 'date',
            'ended_on' => 'date',
            'is_current' => 'boolean',
            'position' => 'integer',
        ];
    }

    public function candidate(): BelongsTo
    {
        return $this->belongsTo(Candidate::class);
    }

    /** "Mar 2019 – Jun 2022" or "Mar 2019 – today", in $locale. */
    public function period(?string $locale = null): string
    {
        $locale ??= app()->getLocale();
        $month = fn ($date) => $date->clone()->locale($locale)->isoFormat('MMM YYYY');

        $end = $this->is_current || $this->ended_on === null
            ? __('talent.background.present', [], $locale)
            : $month($this->ended_on);

        return $month($this->started_on).' – '.$end;
    }
}
