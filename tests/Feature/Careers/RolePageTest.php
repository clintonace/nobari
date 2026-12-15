<?php

use App\Models\JobRole;
use App\Support\AdminRole;
use App\Support\Careers\EngagementType;
use App\Support\Careers\WorkArrangement;

/**
 * The JSON-LD blocks of a page, decoded.
 *
 * @return list<array<string, mixed>>
 */
function jsonLd(string $html): array
{
    preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', $html, $matches);

    return collect($matches[1])
        ->flatMap(function (string $json) {
            $data = json_decode($json, true, flags: JSON_THROW_ON_ERROR);

            return array_is_list($data) ? $data : [$data];
        })
        ->all();
}

/** @return array<string, mixed>|null */
function schemaOfType(string $html, string $type): ?array
{
    return collect(jsonLd($html))->firstWhere('@type', $type);
}

describe('an open role', function () {
    it('shows the role with Apply now, share links and one H1', function (string $locale) {
        $role = JobRole::factory()->withGerman()->create(['slug' => 'data-analyst', 'title' => ['en' => 'Data Analyst']]);
        $url = $role->publicUrl($locale);

        $html = $this->useLocale($locale)->get(parse_url($url, PHP_URL_PATH))
            ->assertOk()
            ->assertSee(__('careers.role.apply', [], $locale))
            ->assertSee(url($locale.'/'.trans('routes.join', [], $locale)).'?role=data-analyst', false)
            ->assertSee('https://www.linkedin.com/sharing/share-offsite/?url='.rawurlencode($url), false)
            ->assertSee('https://wa.me/?text=', false)
            ->assertSee('https://x.com/intent/post?url='.rawurlencode($url), false)
            ->assertSee('data-copy-link="'.$url.'"', false)
            ->assertDontSee('noindex', false)
            ->getContent();

        expect(substr_count($html, '<h1'))->toBe(1);
    })->with('locales');

    it('lists responsibilities line by line and the skills', function () {
        JobRole::factory()->create([
            'slug' => 'data-analyst',
            'responsibilities' => ['en' => "- Clean data sets\n\n* Build reports\n1. Present findings"],
            'required_skills' => ['en' => ['SQL', 'Power BI']],
            'preferred_skills' => ['en' => ['Python']],
        ]);

        $this->useLocale('en')->get('/en/careers/data-analyst')
            ->assertSeeInOrder(['What you will do', 'Clean data sets', 'Build reports', 'Present findings', 'What you bring', 'SQL', 'Power BI', 'Nice to have', 'Python'])
            ->assertDontSee('- Clean data sets');
    });

    it('shows the salary only when one is set', function () {
        JobRole::factory()->withSalary(45000, 55000)->create(['slug' => 'paid-role']);
        JobRole::factory()->create(['slug' => 'unpaid-role']);

        $this->useLocale('en')->get('/en/careers/paid-role')->assertSee('€45,000–€55,000 per year');
        $this->useLocale('en')->get('/en/careers/unpaid-role')->assertDontSee('Salary');
    });

    it('has Open Graph tags with the role title, summary and share image', function () {
        JobRole::factory()->create(['slug' => 'data-analyst', 'title' => ['en' => 'Data Analyst'], 'summary' => ['en' => 'Turn raw data into decisions.']]);

        $this->useLocale('en')->get('/en/careers/data-analyst')
            ->assertSee('<meta property="og:title" content="Data Analyst', false)
            ->assertSee('<meta property="og:description" content="Turn raw data into decisions.', false)
            ->assertSee('<meta property="og:url" content="'.url('/en/careers/data-analyst').'"', false)
            ->assertSee('<meta property="og:image" content="'.asset('images/og/careers.png').'"', false);

        expect(public_path('images/og/careers.png'))->toBeFile();
    });

    it('links the other language at its own translated URL', function () {
        JobRole::factory()->create(['slug' => 'data-analyst']);

        $this->useLocale('de')->get('/de/karriere/data-analyst')
            ->assertSee('<link rel="canonical" href="'.url('/de/karriere/data-analyst').'">', false)
            ->assertSee('<link rel="alternate" hreflang="en" href="'.url('/en/careers/data-analyst').'">', false)
            ->assertSee('<link rel="alternate" hreflang="x-default" href="'.url('/en/careers/data-analyst').'">', false)
            ->assertSee('href="'.url('/en/careers/data-analyst').'"', false)
            ->assertDontSee('/en/karriere/', false);
    });

    it('404s for an unknown slug', function () {
        $this->useLocale('en')->get('/en/careers/no-such-role')->assertNotFound();
    });
});

describe('JobPosting structured data', function () {
    it('is valid JobPosting JSON with Google\'s required and recommended fields', function () {
        $role = JobRole::factory()->withSalary(45000, 55000)->create([
            'slug' => 'data-analyst',
            'title' => ['en' => 'Data Analyst'],
            'summary' => ['en' => "First paragraph & more.\n\nSecond <b>paragraph</b>."],
            'engagement_type' => EngagementType::PartTime,
            'deadline' => '2027-01-09',
            'published_at' => '2026-12-01 09:00:00',
        ]);

        $html = $this->useLocale('en')->get('/en/careers/data-analyst')->assertOk()->getContent();
        $posting = schemaOfType($html, 'JobPosting');

        expect($posting)->not->toBeNull()
            ->and($posting['@context'])->toBe('https://schema.org')
            ->and($posting['title'])->toBe('Data Analyst')
            ->and($posting['datePosted'])->toBe('2026-12-01')
            ->and($posting['validThrough'])->toBe('2027-01-09T23:59:59+01:00')
            ->and($posting['employmentType'])->toBe('PART_TIME')
            ->and($posting['hiringOrganization'])->toMatchArray(['@type' => 'Organization', 'name' => 'NOBARI Pro Services Ltd.'])
            ->and($posting['url'])->toBe($role->publicUrl('en'))
            ->and($posting['jobLocation'])->toBe(['@type' => 'Place', 'address' => ['@type' => 'PostalAddress', 'addressLocality' => 'Berlin', 'addressCountry' => 'DE']])
            ->and($posting)->not->toHaveKey('jobLocationType')
            ->and($posting['baseSalary'])->toBe([
                '@type' => 'MonetaryAmount',
                'currency' => 'EUR',
                'value' => ['@type' => 'QuantitativeValue', 'minValue' => 45000, 'maxValue' => 55000, 'unitText' => 'YEAR'],
            ])
            ->and($posting['description'])->toStartWith('<p>First paragraph &amp; more.</p><p>Second &lt;b&gt;paragraph&lt;/b&gt;.</p>')
            ->and($posting['description'])->toContain('<h3>What you bring</h3><ul><li>SQL</li>');

        // Dates parse as ISO 8601.
        expect(DateTimeImmutable::createFromFormat(DATE_ATOM, $posting['validThrough']))->not->toBeFalse();
    });

    it('marks remote roles as TELECOMMUTE with the applicant country', function () {
        JobRole::factory()->create(['slug' => 'remote-role', 'work_arrangement' => WorkArrangement::Remote, 'country' => 'DE']);

        $posting = schemaOfType($this->useLocale('en')->get('/en/careers/remote-role')->getContent(), 'JobPosting');

        expect($posting['jobLocationType'])->toBe('TELECOMMUTE')
            ->and($posting['applicantLocationRequirements'])->toBe(['@type' => 'Country', 'name' => 'DE'])
            ->and($posting)->not->toHaveKey('jobLocation');
    });

    it('maps every engagement type to a schema.org employment type', function (EngagementType $type, string $expected) {
        expect($type->schemaOrg())->toBe($expected);
    })->with([
        [EngagementType::FullTime, 'FULL_TIME'],
        [EngagementType::PartTime, 'PART_TIME'],
        [EngagementType::Contract, 'CONTRACTOR'],
        [EngagementType::Temporary, 'TEMPORARY'],
        [EngagementType::Internship, 'INTERN'],
    ]);

    it('uses the German text and URL on the German page', function () {
        JobRole::factory()->withGerman(['title' => 'Datenanalyst (m/w/d)'])->create(['slug' => 'data-analyst']);

        $posting = schemaOfType($this->useLocale('de')->get('/de/karriere/data-analyst')->getContent(), 'JobPosting');

        expect($posting['title'])->toBe('Datenanalyst (m/w/d)')
            ->and($posting['url'])->toBe(url('/de/karriere/data-analyst'));
    });

    it('adds a BreadcrumbList: Home, Careers, the role', function () {
        JobRole::factory()->create(['slug' => 'data-analyst', 'title' => ['en' => 'Data Analyst']]);

        $breadcrumbs = schemaOfType($this->useLocale('en')->get('/en/careers/data-analyst')->getContent(), 'BreadcrumbList');

        expect(collect($breadcrumbs['itemListElement'])->map(fn ($item) => [$item['position'], $item['name'], $item['item']])->all())->toBe([
            [1, 'Home', url('/en')],
            [2, 'Careers', url('/en/careers')],
            [3, 'Data Analyst', url('/en/careers/data-analyst')],
        ]);
    });
});

describe('a closed role', function () {
    it('keeps its page with a closed message, no Apply and no JobPosting', function (string $state) {
        JobRole::factory()->{$state}()->create(['slug' => 'old-role', 'title' => ['en' => 'Old Role']]);

        $html = $this->useLocale('en')->get('/en/careers/old-role')
            ->assertOk()
            ->assertSee('This role is closed')
            ->assertSee('Old Role')
            ->assertSee('See open roles')
            ->assertSee('<meta name="robots" content="noindex', false)
            ->assertDontSee('Apply now')
            ->assertDontSee('Apply by')
            ->assertDontSee('data-copy-link', false)
            ->getContent();

        expect(schemaOfType($html, 'JobPosting'))->toBeNull()
            ->and(schemaOfType($html, 'BreadcrumbList'))->not->toBeNull();
    })->with(['closed', 'pastDeadline']);
});

describe('a draft role', function () {
    it('is not found for guests', function () {
        JobRole::factory()->draft()->create(['slug' => 'draft-role']);
        JobRole::factory()->create(['slug' => 'scheduled-role', 'published_at' => now()->addDay()]);

        $this->useLocale('en')->get('/en/careers/draft-role')->assertNotFound();
        $this->useLocale('en')->get('/en/careers/scheduled-role')->assertNotFound();
    });

    it('is a private, noindex preview for staff who can manage roles', function (AdminRole $role) {
        JobRole::factory()->draft()->create(['slug' => 'draft-role', 'title' => ['en' => 'Draft Role']]);

        $this->actingAs(staffUser($role))
            ->useLocale('en')->get('/en/careers/draft-role')
            ->assertOk()
            ->assertSee('Draft Role')
            ->assertSee('only staff can see this page')
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertDontSee('"@type":"JobPosting"', false);
    })->with([AdminRole::Recruiter, AdminRole::SuperAdmin]);

    it('stays hidden from content editors', function () {
        JobRole::factory()->draft()->create(['slug' => 'draft-role']);

        $this->actingAs(staffUser(AdminRole::ContentEditor))
            ->useLocale('en')->get('/en/careers/draft-role')
            ->assertNotFound();
    });
});
