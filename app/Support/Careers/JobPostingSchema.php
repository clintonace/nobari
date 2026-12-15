<?php

namespace App\Support\Careers;

use App\Models\JobRole;

/**
 * schema.org JSON-LD for role pages: JobPosting (open roles only) and BreadcrumbList.
 *
 * Follows Google's job posting guidelines: description as HTML, datePosted,
 * validThrough from the deadline, employmentType, hiringOrganization, and either
 * jobLocation (on-site, hybrid) or TELECOMMUTE with the applicant country (remote).
 */
final class JobPostingSchema
{
    /** @return array<string, mixed> */
    public static function jobPosting(JobRole $role, string $locale): array
    {
        $schema = [
            '@context' => 'https://schema.org',
            '@type' => 'JobPosting',
            'title' => trim((string) $role->translated('title', $locale)),
            'description' => self::description($role, $locale),
            'identifier' => [
                '@type' => 'PropertyValue',
                'name' => __('ui.brand.legal_name', [], $locale),
                'value' => (string) $role->getKey(),
            ],
            'datePosted' => ($role->published_at ?? $role->created_at ?? now())->toDateString(),
            'employmentType' => $role->engagement_type->schemaOrg(),
            // Phase 10: the same @id as the Organization on the homepage.
            'hiringOrganization' => [
                '@type' => 'Organization',
                '@id' => url('/').'/#organization',
                'name' => __('ui.brand.legal_name', [], $locale),
                'url' => url($locale),
                'sameAs' => url('/'),
            ],
            'industry' => $role->workstream->label($locale),
            'url' => $role->publicUrl($locale),
            'directApply' => true,
        ];

        if ($closesAt = $role->closesAt()) {
            $schema['validThrough'] = $closesAt->toIso8601String();
        }

        if ($role->work_arrangement === WorkArrangement::Remote) {
            $schema['jobLocationType'] = 'TELECOMMUTE';
            $schema['applicantLocationRequirements'] = [
                '@type' => 'Country',
                'name' => $role->country,
            ];
        } else {
            $schema['jobLocation'] = [
                '@type' => 'Place',
                'address' => array_filter([
                    '@type' => 'PostalAddress',
                    'addressLocality' => $role->city,
                    'addressCountry' => $role->country,
                ]),
            ];
        }

        if ($role->salary_min !== null || $role->salary_max !== null) {
            $schema['baseSalary'] = [
                '@type' => 'MonetaryAmount',
                'currency' => $role->salary_currency ?? 'EUR',
                'value' => array_filter([
                    '@type' => 'QuantitativeValue',
                    'minValue' => $role->salary_min,
                    'maxValue' => $role->salary_max,
                    'unitText' => ($role->salary_period ?? SalaryPeriod::Year)->schemaOrg(),
                ], fn ($value) => $value !== null),
            ];
        }

        $skills = $role->skillList('required_skills', $locale);

        if ($skills !== []) {
            $schema['skills'] = implode(', ', $skills);
        }

        return $schema;
    }

    /** @return array<string, mixed> */
    public static function breadcrumbs(JobRole $role, string $locale): array
    {
        $items = [
            [__('ui.nav.home', [], $locale), url($locale)],
            [__('ui.nav.careers', [], $locale), url($locale.'/'.trans('routes.careers', [], $locale))],
            [trim((string) $role->translated('title', $locale)), $role->publicUrl($locale)],
        ];

        return [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => collect($items)->map(fn (array $item, int $index) => [
                '@type' => 'ListItem',
                'position' => $index + 1,
                'name' => $item[0],
                'item' => $item[1],
            ])->all(),
        ];
    }

    /** Summary, responsibilities and skills as simple, escaped HTML. */
    private static function description(JobRole $role, string $locale): string
    {
        $e = fn (string $text) => htmlspecialchars($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $list = fn (array $items) => '<ul>'.implode('', array_map(fn ($item) => '<li>'.$e($item).'</li>', $items)).'</ul>';

        $html = collect(preg_split('/\R{2,}/', trim((string) $role->translated('summary', $locale))))
            ->filter()
            ->map(fn (string $paragraph) => '<p>'.$e(trim($paragraph)).'</p>')
            ->implode('');

        foreach ([
            'responsibilities' => $role->responsibilityList($locale),
            'required_skills' => $role->skillList('required_skills', $locale),
            'preferred_skills' => $role->skillList('preferred_skills', $locale),
        ] as $key => $items) {
            if ($items !== []) {
                $html .= '<h3>'.$e(__("careers.role.{$key}", [], $locale)).'</h3>'.$list($items);
            }
        }

        return $html;
    }
}
