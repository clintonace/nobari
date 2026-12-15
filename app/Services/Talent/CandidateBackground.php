<?php

namespace App\Services\Talent;

use App\Models\Candidate;
use App\Models\CandidateEducation;
use App\Models\CandidateExperience;
use App\Support\Countries;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator as ValidatorFactory;
use Illuminate\Validation\Validator;
use InvalidArgumentException;

/**
 * A candidate's academic qualifications and work experience (Phase 11
 * addition): the optional steps 4 and 5 after the Talent Network form and
 * the dashboard's "Education & experience" page.
 *
 * The forms hold rows as plain strings (form rows); the tables hold records.
 * This class checks form rows, turns them into records and back, and
 * replaces a candidate's list. Records are plain arrays, so they can also
 * wait in Candidate::pending_update until a confirmed profile's owner
 * confirms them (App\Services\TalentRegistrar).
 */
final class CandidateBackground
{
    public const EDUCATIONS = 'educations';

    public const EXPERIENCES = 'experiences';

    /** @return array{qualification: string, field: string, institution: string, country: string, startYear: string, endYear: string} */
    public static function blankEducation(): array
    {
        return ['qualification' => '', 'field' => '', 'institution' => '', 'country' => '', 'startYear' => '', 'endYear' => ''];
    }

    /** @return array{jobTitle: string, employer: string, location: string, start: string, end: string, current: bool, description: string} */
    public static function blankExperience(): array
    {
        return ['jobTitle' => '', 'employer' => '', 'location' => '', 'start' => '', 'end' => '', 'current' => false, 'description' => ''];
    }

    /**
     * Trims every row and drops the rows left completely empty (an unused
     * "Add" row is not an error).
     *
     * @param  array<int, mixed>  $rows
     * @return list<array<string, mixed>>
     */
    public static function clean(string $kind, array $rows): array
    {
        $blank = $kind === self::EDUCATIONS ? self::blankEducation() : self::blankExperience();

        return collect($rows)
            ->filter(fn ($row) => is_array($row))
            ->map(function (array $row) use ($blank) {
                $row = array_intersect_key($row + $blank, $blank);

                return array_map(fn ($value) => is_string($value) ? trim($value) : $value, $row);
            })
            ->reject(fn (array $row) => collect($row)->every(fn ($value) => $value === '' || $value === false || $value === null))
            ->values()
            ->all();
    }

    /**
     * Checks cleaned form rows ($data = ['educations' => rows] or
     * ['experiences' => rows]). Error keys are educations.0.institution etc.
     *
     * @param  array<string, list<array<string, mixed>>>  $data
     */
    public static function validator(string $kind, array $data): Validator
    {
        $validator = ValidatorFactory::make($data, self::rules($kind), [], self::attributes($kind));

        return $validator->after(function (Validator $validator) use ($kind, $data) {
            foreach ($data[$kind] ?? [] as $index => $row) {
                $kind === self::EDUCATIONS
                    ? self::checkYears($validator, $index, $row)
                    : self::checkMonths($validator, $index, $row);
            }
        });
    }

    /** @return array<string, mixed> */
    public static function rules(string $kind): array
    {
        $year = (int) now()->year;
        $earliest = (int) config('talent.background.earliest_year');

        return match ($kind) {
            self::EDUCATIONS => [
                'educations' => ['array', 'max:'.config('talent.background.max_educations')],
                'educations.*.qualification' => ['required', 'string', 'max:150'],
                'educations.*.field' => ['nullable', 'string', 'max:150'],
                'educations.*.institution' => ['required', 'string', 'max:150'],
                'educations.*.country' => ['nullable', 'string', function (string $attribute, mixed $value, \Closure $fail) {
                    if (filled($value) && ! Countries::exists((string) $value)) {
                        $fail(__('talent.errors.country'));
                    }
                }],
                'educations.*.startYear' => ['nullable', 'integer', "between:{$earliest},{$year}"],
                // An expected graduation year may lie ahead.
                'educations.*.endYear' => ['nullable', 'integer', "between:{$earliest},".($year + 8)],
            ],
            self::EXPERIENCES => [
                'experiences' => ['array', 'max:'.config('talent.background.max_experiences')],
                'experiences.*.jobTitle' => ['required', 'string', 'max:120'],
                'experiences.*.employer' => ['required', 'string', 'max:150'],
                'experiences.*.location' => ['nullable', 'string', 'max:120'],
                'experiences.*.start' => ['required', 'date_format:Y-m'],
                'experiences.*.end' => ['nullable', 'date_format:Y-m'],
                'experiences.*.current' => ['boolean'],
                'experiences.*.description' => ['nullable', 'string', 'max:'.config('talent.background.description_max')],
            ],
            default => throw new InvalidArgumentException("Unknown list: {$kind}"),
        };
    }

    /** @return array<string, string> */
    public static function attributes(string $kind): array
    {
        $fields = $kind === self::EDUCATIONS
            ? array_keys(self::blankEducation())
            : array_keys(self::blankExperience());

        return collect($fields)
            ->mapWithKeys(fn (string $field) => ["{$kind}.*.{$field}" => __("talent.background.fields.{$field}")])
            ->put($kind, __("talent.background.{$kind}.title"))
            ->all();
    }

    /**
     * @param  list<array<string, mixed>>  $rows  cleaned and checked form rows
     * @return list<array<string, mixed>> records for candidate_educations
     */
    public static function educationRecords(array $rows): array
    {
        return array_map(fn (array $row) => [
            'qualification' => (string) $row['qualification'],
            'field_of_study' => ($row['field'] ?? '') !== '' ? (string) $row['field'] : null,
            'institution' => (string) $row['institution'],
            'country' => ($row['country'] ?? '') !== '' ? strtoupper((string) $row['country']) : null,
            'start_year' => ($row['startYear'] ?? '') !== '' ? (int) $row['startYear'] : null,
            'end_year' => ($row['endYear'] ?? '') !== '' ? (int) $row['endYear'] : null,
        ], $rows);
    }

    /**
     * @param  list<array<string, mixed>>  $rows  cleaned and checked form rows
     * @return list<array<string, mixed>> records for candidate_experiences
     */
    public static function experienceRecords(array $rows): array
    {
        return array_map(function (array $row) {
            $current = (bool) ($row['current'] ?? false);

            return [
                'job_title' => (string) $row['jobTitle'],
                'employer' => (string) $row['employer'],
                'location' => ($row['location'] ?? '') !== '' ? (string) $row['location'] : null,
                'started_on' => $row['start'].'-01',
                'ended_on' => ! $current && ($row['end'] ?? '') !== '' ? $row['end'].'-01' : null,
                'is_current' => $current,
                'description' => ($row['description'] ?? '') !== '' ? (string) $row['description'] : null,
            ];
        }, $rows);
    }

    /** @return list<array<string, string>> the candidate's qualifications as form rows */
    public static function educationRows(Candidate $candidate): array
    {
        return $candidate->educations()->get()->map(fn (CandidateEducation $education) => [
            'qualification' => $education->qualification,
            'field' => (string) $education->field_of_study,
            'institution' => $education->institution,
            'country' => (string) $education->country,
            'startYear' => (string) ($education->start_year ?? ''),
            'endYear' => (string) ($education->end_year ?? ''),
        ])->values()->all();
    }

    /** @return list<array<string, mixed>> the candidate's work experience as form rows */
    public static function experienceRows(Candidate $candidate): array
    {
        return $candidate->experiences()->get()->map(fn (CandidateExperience $experience) => [
            'jobTitle' => $experience->job_title,
            'employer' => $experience->employer,
            'location' => (string) $experience->location,
            'start' => $experience->started_on->format('Y-m'),
            'end' => (string) $experience->ended_on?->format('Y-m'),
            'current' => $experience->is_current,
            'description' => (string) $experience->description,
        ])->values()->all();
    }

    /**
     * Replaces one of the candidate's lists with $records (in that order).
     *
     * @param  list<array<string, mixed>>  $records  from educationRecords() or experienceRecords()
     */
    public function replace(Candidate $candidate, string $kind, array $records): void
    {
        if (! in_array($kind, [self::EDUCATIONS, self::EXPERIENCES], true)) {
            throw new InvalidArgumentException("Unknown list: {$kind}");
        }

        DB::transaction(function () use ($candidate, $kind, $records) {
            $candidate->{$kind}()->delete();

            foreach (array_values($records) as $position => $record) {
                $candidate->{$kind}()->create($record + ['position' => $position]);
            }
        });

        $candidate->unsetRelation($kind);
    }

    /** An end year before the start year. */
    private static function checkYears(Validator $validator, int $index, array $row): void
    {
        $start = $row['startYear'] ?? '';
        $end = $row['endYear'] ?? '';

        if (is_numeric($start) && is_numeric($end) && (int) $end < (int) $start) {
            $validator->errors()->add("educations.{$index}.endYear", __('talent.background.errors.end_before_start'));
        }
    }

    /** Months in the future, a missing end month, or an end before the start. */
    private static function checkMonths(Validator $validator, int $index, array $row): void
    {
        $month = fn (mixed $value) => is_string($value) && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $value)
            ? Carbon::createFromFormat('!Y-m', $value)
            : null;

        $thisMonth = now()->startOfMonth();
        $start = $month($row['start'] ?? null);
        $end = $month($row['end'] ?? null);
        $current = (bool) ($row['current'] ?? false);

        if ($start && $start->greaterThan($thisMonth)) {
            $validator->errors()->add("experiences.{$index}.start", __('talent.background.errors.future'));
        }

        if ($current) {
            return;
        }

        if (($row['end'] ?? '') === '') {
            $validator->errors()->add("experiences.{$index}.end", __('talent.background.errors.end_required'));

            return;
        }

        if ($end && $end->greaterThan($thisMonth)) {
            $validator->errors()->add("experiences.{$index}.end", __('talent.background.errors.future'));
        } elseif ($end && $start && $end->lessThan($start)) {
            $validator->errors()->add("experiences.{$index}.end", __('talent.background.errors.end_before_start'));
        }
    }
}
