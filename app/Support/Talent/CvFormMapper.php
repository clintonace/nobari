<?php

namespace App\Support\Talent;

use App\Models\Skill;
use App\Support\Countries;
use App\Support\Phone;
use Illuminate\Support\Str;

/**
 * Turns what CvParser read from a CV into values for the Talent Network form
 * (App\Livewire\TalentRegistration property names). Only values the form
 * accepts are returned; the rest is left for the candidate to fill in.
 *
 * - country: "Germany", "Deutschland", "DE" or "UK" → an ISO code.
 * - phone: split into the calling-code country and the number.
 * - years_experience → an experience level (students choose theirs).
 * - skills: the approved spelling where the skill is known.
 * - education and languages: the form has no fields for them, so they are not used.
 */
final class CvFormMapper
{
    /** Names people write that the country list does not use. */
    private const COUNTRY_ALIASES = [
        'uk' => 'GB', 'u.k.' => 'GB', 'england' => 'GB', 'scotland' => 'GB', 'wales' => 'GB', 'northern ireland' => 'GB',
        'great britain' => 'GB', 'britain' => 'GB', 'grossbritannien' => 'GB', 'großbritannien' => 'GB',
        'usa' => 'US', 'u.s.' => 'US', 'u.s.a.' => 'US', 'us' => 'US', 'america' => 'US', 'united states of america' => 'US',
        'holland' => 'NL', 'netherlands' => 'NL', 'czech republic' => 'CZ', 'tschechien' => 'CZ', 'russia' => 'RU',
        'south korea' => 'KR', 'korea' => 'KR', 'turkey' => 'TR', 'türkiye' => 'TR', 'turkiye' => 'TR', 'ivory coast' => 'CI',
        'uae' => 'AE', 'emirates' => 'AE', 'vietnam' => 'VN', 'deutschland' => 'DE', 'österreich' => 'AT', 'schweiz' => 'CH',
    ];

    /** For calling codes shared by several countries: the usual one. */
    private const MAIN_REGION = [
        '1' => 'US', '7' => 'RU', '44' => 'GB', '39' => 'IT', '47' => 'NO', '61' => 'AU', '64' => 'NZ', '212' => 'MA',
        '262' => 'RE', '290' => 'SH', '358' => 'FI', '590' => 'GP', '599' => 'CW', '672' => 'NF', '246' => 'IO', '34' => 'ES',
    ];

    /**
     * @param  array<string, mixed>  $parsed  CvParser::parse() output (or part of it)
     * @param  string  $defaultRegion  calling-code country for a number written without one
     * @return array<string, string|list<string>> form property => value
     */
    public static function toForm(array $parsed, string $defaultRegion = 'DE'): array
    {
        $form = [];
        $country = self::country($parsed['country'] ?? null);

        $form['name'] = self::text($parsed['name'] ?? null, 120);
        $form['email'] = self::text($parsed['email'] ?? null, 190);
        $form['country'] = $country;
        $form['city'] = self::city($parsed['city'] ?? null);
        $form['jobTitle'] = self::text($parsed['job_title'] ?? null, 120);
        $form['experience'] = self::experience($parsed['years_experience'] ?? null);
        $form['linkedin'] = self::text($parsed['linkedin_url'] ?? null, 255);
        $form['portfolio'] = self::text($parsed['portfolio_url'] ?? null, 255);

        if (($phone = self::phone($parsed['phone'] ?? null, $country ?? $defaultRegion)) !== null) {
            [$form['phoneCountry'], $form['phone']] = $phone;
        }

        $skills = self::skills($parsed['skills'] ?? []);

        if ($skills !== []) {
            $form['skills'] = $skills;
        }

        return array_filter($form, fn ($value) => $value !== null && $value !== '' && $value !== []);
    }

    public static function country(mixed $value): ?string
    {
        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        $key = mb_strtolower(trim((string) preg_replace('/^the\s+/i', '', trim($value))), 'UTF-8');

        if (isset(self::COUNTRY_ALIASES[$key])) {
            return self::COUNTRY_ALIASES[$key];
        }

        if (preg_match('/^[a-z]{2}$/', $key) && Countries::exists($key)) {
            return strtoupper($key);
        }

        foreach (['en', 'de'] as $locale) {
            foreach (Countries::options($locale) as $code => $name) {
                if (mb_strtolower($name, 'UTF-8') === $key) {
                    return $code;
                }
            }
        }

        return null;
    }

    /** Experience level for a number of years (Student is never guessed). */
    public static function experience(mixed $years): ?string
    {
        if (! is_int($years) && ! is_float($years)) {
            return null;
        }

        return match (true) {
            $years < 1 => ExperienceLevel::Entry->value,
            $years < 3 => ExperienceLevel::Junior->value,
            $years < 5 => ExperienceLevel::Mid->value,
            $years < 10 => ExperienceLevel::Senior->value,
            default => ExperienceLevel::Lead->value,
        };
    }

    /**
     * [calling-code country, national number] for the form's two phone fields,
     * or null when the text is not a usable number.
     *
     * @return array{0: string, 1: string}|null
     */
    public static function phone(mixed $value, string $region): ?array
    {
        if (! is_string($value) || ($e164 = Phone::normalize($value, $region)) === null) {
            return null;
        }

        $digits = substr($e164, 1);
        $owner = Phone::callingCode($region) !== null && str_starts_with($digits, Phone::callingCode($region)) ? strtoupper($region) : null;

        if ($owner === null) {
            foreach ([3, 2, 1] as $length) {
                $code = substr($digits, 0, $length);
                $regions = array_keys(Phone::CALLING_CODES, $code, true);

                if ($regions !== []) {
                    $owner = self::MAIN_REGION[$code] ?? $regions[0];
                    break;
                }
            }
        }

        if ($owner === null) {
            return null;
        }

        $national = substr($digits, strlen((string) Phone::callingCode($owner)));

        // The form must turn it back into the same number.
        return Phone::normalize($national, $owner) === $e164 ? [$owner, $national] : null;
    }

    /** @return list<string> */
    public static function skills(mixed $skills): array
    {
        if (! is_array($skills)) {
            return [];
        }

        $skills = array_slice(array_values(array_filter($skills, 'is_string')), 0, (int) config('talent.skills.max'));
        $known = Skill::query()->approved()
            ->whereIn('slug', array_map(fn (string $skill) => Skill::slugFor($skill), $skills))
            ->pluck('name', 'slug');

        return array_values(array_unique(array_map(fn (string $skill) => $known[Skill::slugFor($skill)] ?? $skill, $skills)));
    }

    private static function city(mixed $value): ?string
    {
        // "10115 Berlin" or "Berlin 10115" → "Berlin"; "Berlin, Germany" → "Berlin".
        $city = self::text($value, 120);
        $city = $city === null ? null : trim((string) preg_replace('/^\d{3,6}\s+|\s+\d{3,6}$/', '', Str::before($city, ',')));

        return $city !== null && $city !== '' && mb_strlen($city) <= 80 ? $city : null;
    }

    private static function text(mixed $value, int $max): ?string
    {
        return is_string($value) && trim($value) !== '' && mb_strlen(trim($value)) <= $max ? trim($value) : null;
    }
}
