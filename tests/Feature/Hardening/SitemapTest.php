<?php

use App\Models\JobRole;
use App\Models\Page;
use App\Support\PageStatus;

/*
| Sitemaps and robots.txt (Phase 10): /sitemap.xml indexes one sitemap per
| language; each lists the live public pages and the listed roles with their
| hreflang alternates.
*/

/** The <loc> URLs of a sitemap. @return list<string> */
function sitemapUrls(string $xml): array
{
    preg_match_all('#<loc>(.*?)</loc>#', $xml, $matches);

    return $matches[1];
}

it('indexes one sitemap per language', function () {
    $response = $this->get('/sitemap.xml')->assertOk();

    expect($response->headers->get('Content-Type'))->toContain('text/xml')
        ->and($response->headers->get('Cache-Control'))->toContain('public')
        ->and(sitemapUrls($response->getContent()))->toBe([url('sitemap-en.xml'), url('sitemap-de.xml')]);
});

it('lists every public page in its language, with hreflang alternates', function (string $locale) {
    $xml = $this->get("/sitemap-{$locale}.xml")->assertOk()->getContent();
    $urls = sitemapUrls($xml);

    foreach (['home', 'about', 'what_we_do', 'why_nobari', 'careers', 'faqs', 'contact', 'join', 'imprint', 'privacy', 'terms'] as $page) {
        expect($urls)->toContain(url(localizedPath($page, $locale)));
    }

    expect($xml)->toContain('<xhtml:link rel="alternate" hreflang="en" href="'.url('/en/careers').'" />')
        ->and($xml)->toContain('<xhtml:link rel="alternate" hreflang="de" href="'.url('/de/karriere').'" />')
        ->and($xml)->toContain('<xhtml:link rel="alternate" hreflang="x-default" href="'.url('/en/careers').'" />');
})->with('locales');

it('lists the listed roles in both languages, and no others', function () {
    $open = JobRole::factory()->withGerman()->create(['slug' => 'data-analyst']);
    JobRole::factory()->draft()->create(['slug' => 'draft-role']);
    JobRole::factory()->closed()->create(['slug' => 'closed-role']);
    JobRole::factory()->pastDeadline()->create(['slug' => 'expired-role']);
    JobRole::factory()->create(['slug' => 'later-role', 'published_at' => now()->addDay()]);

    $en = $this->get('/sitemap-en.xml')->getContent();
    $de = $this->get('/sitemap-de.xml')->getContent();

    expect(sitemapUrls($en))->toContain($open->publicUrl('en'))
        ->and(sitemapUrls($de))->toContain($open->publicUrl('de'))
        ->and($en)->toContain('hreflang="de" href="'.$open->publicUrl('de').'"')
        ->and($en)->toContain('<lastmod>'.$open->updated_at->format(DATE_ATOM).'</lastmod>');

    foreach (['draft-role', 'closed-role', 'expired-role', 'later-role'] as $slug) {
        expect($en)->not->toContain("/careers/{$slug}")
            ->and($de)->not->toContain("/karriere/{$slug}");
    }
});

it('leaves out CMS pages that are not published, and pages that are never indexed', function () {
    Page::query()->where('key', 'about')->update(['status' => PageStatus::Draft]);
    Page::query()->where('key', 'faqs')->update(['published_at' => now()->addWeek()]);

    $xml = $this->get('/sitemap-en.xml')->getContent();

    expect($xml)->not->toContain(url('/en/about'))
        ->and($xml)->not->toContain('german-lessons')
        ->and($xml)->not->toContain(url('/en/faqs'))
        ->and($xml)->not->toContain('/thanks')
        ->and($xml)->not->toContain('/talent/')
        ->and($xml)->not->toContain('/admin');
});

it('has no sitemap for an unsupported language', function () {
    $this->get('/sitemap-fr.xml')->assertNotFound();
});

it('serves robots.txt pointing to the sitemap and keeping crawlers out of the admin', function () {
    $response = $this->get('/robots.txt')->assertOk();

    expect($response->headers->get('Content-Type'))->toContain('text/plain')
        ->and($response->getContent())->toContain("User-agent: *\n")
        ->and($response->getContent())->toContain("Disallow: /admin\n")
        ->and($response->getContent())->toContain("Disallow: /talent/\n")
        ->and($response->getContent())->toContain('Sitemap: '.url('sitemap.xml'))
        ->and(file_exists(public_path('robots.txt')))->toBeFalse();
});
