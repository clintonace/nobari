<?php

use App\Models\JobRole;
use App\Settings\SiteSettings;

/*
| JSON-LD (Phase 10): Organization on the homepage from /admin/settings,
| FAQPage on the FAQs page, JobPosting linked to the same Organization.
*/

/** @return list<array<string, mixed>> */
function structuredData(string $html): array
{
    preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', $html, $matches);

    return collect($matches[1])
        ->flatMap(function (string $json) {
            $data = json_decode($json, true, flags: JSON_THROW_ON_ERROR);

            return array_is_list($data) ? $data : [$data];
        })
        ->all();
}

it('describes the company as an Organization on the homepage, from Settings', function (string $locale) {
    $settings = app(SiteSettings::class);
    $settings->contact_email = 'hello@nobari.example';
    $settings->phone = '+49 30 1234567';
    $settings->address = "Musterstraße 1\n10115 Berlin";
    $settings->social_links = [
        ['network' => 'linkedin', 'url' => 'https://www.linkedin.com/company/nobari'],
        ['network' => 'x', 'url' => 'javascript:alert(1)'],
    ];
    $settings->save();

    $html = $this->useLocale($locale)->get("/{$locale}")->assertOk()->getContent();
    $organization = collect(structuredData($html))->firstWhere('@type', 'Organization');

    expect($organization)->toMatchArray([
        '@context' => 'https://schema.org',
        '@id' => url('/').'/#organization',
        'name' => 'NOBARI Pro Services Ltd.',
        'url' => url($locale),
        'email' => 'hello@nobari.example',
        'telephone' => '+49 30 1234567',
        'address' => 'Musterstraße 1, 10115 Berlin',
        'sameAs' => ['https://www.linkedin.com/company/nobari'],
    ])
        ->and($organization['description'])->not->toBeEmpty()
        ->and($organization['contactPoint'])->toMatchArray([
            '@type' => 'ContactPoint',
            'email' => 'hello@nobari.example',
            'url' => url(localizedPath('contact', $locale)),
            'availableLanguage' => ['English', 'German'],
        ]);
})->with('locales');

it('has no Organization on other pages', function () {
    $html = $this->useLocale('en')->get('/en/about')->assertOk()->getContent();

    expect(collect(structuredData($html))->firstWhere('@type', 'Organization'))->toBeNull();
});

it('lists the FAQs as a FAQPage', function () {
    $html = $this->useLocale('en')->get('/en/faqs')->assertOk()->getContent();
    $faqPage = collect(structuredData($html))->firstWhere('@type', 'FAQPage');

    expect($faqPage['mainEntity'])->not->toBeEmpty()
        ->and($faqPage['mainEntity'][0])->toHaveKeys(['@type', 'name', 'acceptedAnswer'])
        ->and($faqPage['mainEntity'][0]['@type'])->toBe('Question')
        ->and($faqPage['mainEntity'][0]['acceptedAnswer']['@type'])->toBe('Answer');
});

it('links a JobPosting to the homepage Organization and trims the title', function () {
    JobRole::factory()->create(['slug' => 'data-analyst', 'title' => ['en' => 'Data Analyst ']]);

    $html = $this->useLocale('en')->get('/en/careers/data-analyst')->assertOk()->getContent();
    $data = collect(structuredData($html));

    expect($data->firstWhere('@type', 'JobPosting')['title'])->toBe('Data Analyst')
        ->and($data->firstWhere('@type', 'JobPosting')['hiringOrganization'])->toMatchArray([
            '@id' => url('/').'/#organization',
            'name' => 'NOBARI Pro Services Ltd.',
            'url' => url('en'),
        ])
        ->and(last($data->firstWhere('@type', 'BreadcrumbList')['itemListElement'])['name'])->toBe('Data Analyst');
});
