<?php

namespace App\Livewire\Concerns;

use App\Services\Talent\CandidateBackground;
use App\Support\Countries;

/**
 * Education and work experience rows in a Livewire form (Phase 11 addition):
 * steps 4 and 5 of App\Livewire\TalentRegistration and the dashboard's
 * App\Livewire\Account\BackgroundForm. The view is
 * resources/views/livewire/partials/background-fields.blade.php.
 */
trait EditsBackground
{
    /** @var list<array<string, string>> */
    public array $educations = [];

    /** @var list<array<string, mixed>> */
    public array $experiences = [];

    public function addEducation(): void
    {
        if (count($this->educations) < (int) config('talent.background.max_educations')) {
            $this->educations[] = CandidateBackground::blankEducation();
        }
    }

    public function removeEducation(int $index): void
    {
        unset($this->educations[$index]);
        $this->educations = array_values($this->educations);
        $this->resetErrorBag();
    }

    public function addExperience(): void
    {
        if (count($this->experiences) < (int) config('talent.background.max_experiences')) {
            $this->experiences[] = CandidateBackground::blankExperience();
        }
    }

    public function removeExperience(int $index): void
    {
        unset($this->experiences[$index]);
        $this->experiences = array_values($this->experiences);
        $this->resetErrorBag();
    }

    /**
     * Drops empty rows, checks the rest and returns them as records.
     * Throws a ValidationException (shown next to the fields) when a row is incomplete.
     *
     * @return list<array<string, mixed>>
     */
    protected function validatedBackground(string $kind): array
    {
        $this->resetErrorBag();

        $rows = CandidateBackground::clean($kind, $this->{$kind});
        $this->{$kind} = $rows;

        CandidateBackground::validator($kind, [$kind => $rows])->validate();

        return $kind === CandidateBackground::EDUCATIONS
            ? CandidateBackground::educationRecords($rows)
            : CandidateBackground::experienceRecords($rows);
    }

    /** @return array<string, mixed> Options for the view's selects. */
    protected function backgroundOptions(string $locale): array
    {
        $year = (int) now()->year;
        $earliest = (int) config('talent.background.earliest_year');

        return [
            'educationCountries' => Countries::options($locale),
            'startYears' => range($year, $earliest),
            'endYears' => range($year + 8, $earliest),
            'thisMonth' => now()->format('Y-m'),
            'maxEducations' => (int) config('talent.background.max_educations'),
            'maxExperiences' => (int) config('talent.background.max_experiences'),
        ];
    }
}
