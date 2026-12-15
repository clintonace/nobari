<?php

use App\Models\Page;
use App\Support\AdminRole;
use App\Support\PageStatus;

function cmsPage(string $key): Page
{
    return Page::query()->where('key', $key)->firstOrFail();
}

it('serves every CMS page in both languages when published', function (string $locale) {
    foreach (['home', 'about', 'what_we_do', 'why_nobari', 'faqs', 'contact'] as $key) {
        $this->useLocale($locale)->get(localizedPath($key, $locale))->assertOk();
    }
})->with('locales');

it('returns 404 to guests for a draft page', function (string $locale) {
    cmsPage('about')->update(['status' => PageStatus::Draft]);

    $this->useLocale($locale)->get(localizedPath('about', $locale))->assertNotFound();
})->with('locales');

it('returns 404 to guests for a draft homepage', function () {
    cmsPage('home')->update(['status' => PageStatus::Draft]);

    $this->useLocale('en')->get('/en')->assertNotFound();
});

it('returns 404 to guests until a scheduled page goes live', function () {
    cmsPage('about')->update(['published_at' => now()->addDay()]);

    $this->useLocale('en')->get('/en/about')->assertNotFound();

    $this->travel(2)->days();

    $this->useLocale('en')->get('/en/about')->assertOk();
});

it('sets the publish date when a page is published', function () {
    $page = cmsPage('about');
    $page->update(['status' => PageStatus::Draft, 'published_at' => null]);

    $page->update(['status' => PageStatus::Published]);

    expect($page->fresh()->published_at)->not->toBeNull();
});

it('lets staff who may view pages preview a draft', function () {
    cmsPage('about')->update(['status' => PageStatus::Draft]);

    $this->actingAs(staffUser(AdminRole::ContentEditor))
        ->useLocale('en')
        ->get('/en/about')
        ->assertOk()
        ->assertSee(__('ui.preview.text'))
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
        ->assertSee('<meta name="robots" content="noindex, nofollow">', false)
        ->assertHeader('Cache-Control', 'no-store, private');
});

it('hides drafts from staff without permission to view pages', function () {
    cmsPage('about')->update(['status' => PageStatus::Draft]);

    $this->actingAs(staffUser(AdminRole::Recruiter))
        ->useLocale('en')
        ->get('/en/about')
        ->assertNotFound();
});

it('shows no preview banner on a published page', function () {
    $this->actingAs(staffUser(AdminRole::ContentEditor))
        ->useLocale('en')
        ->get('/en/about')
        ->assertOk()
        ->assertDontSee(__('ui.preview.text'));
});

it('shows edited content straight away', function () {
    $page = cmsPage('about');
    $sections = $page->getTranslation('sections', 'en');
    $sections[0]['data']['heading'] = 'A brand new heading';
    $page->setTranslation('sections', 'en', $sections)->save();

    $this->useLocale('en')->get('/en/about')->assertSee('A brand new heading');
});

it('uses the meta title and description from the CMS', function () {
    cmsPage('about')->setTranslation('meta_title', 'en', 'Who we are')
        ->setTranslation('meta_description', 'en', 'A short description from the CMS.')
        ->save();

    $this->useLocale('en')->get('/en/about')
        ->assertSee('<title>Who we are | '.config('app.name').'</title>', false)
        ->assertSee('<meta name="description" content="A short description from the CMS.">', false);
});

it('shows the German text once it is translated', function () {
    $page = cmsPage('about');
    $sections = $page->getTranslation('sections', 'de');
    $sections[0]['data']['heading'] = 'Über NOBARI';
    $page->setTranslation('sections', 'de', $sections)->save();

    $this->useLocale('de')->get('/de/ueber-uns')->assertSee('Über NOBARI');
    $this->useLocale('en')->get('/en/about')->assertDontSee('Über NOBARI');
});

it('falls back to the English blocks when a language has none', function () {
    $page = cmsPage('about');
    $page->setTranslation('sections', 'de', [])->save();

    $english = $page->getTranslation('sections', 'en')[0]['data']['heading'];

    $this->useLocale('de')->get('/de/ueber-uns')->assertOk()->assertSee(e($english), false);
});

it('renders Markdown safely: no raw HTML or script links from editors', function () {
    $page = cmsPage('about');
    $sections = $page->getTranslation('sections', 'en');
    $sections[1]['data']['body'] = 'Hello <script>alert(1)</script> **bold** [bad](javascript:alert(1))';
    $page->setTranslation('sections', 'en', $sections)->save();

    $this->useLocale('en')->get('/en/about')
        ->assertDontSee('<script>alert(1)</script>', false)
        ->assertDontSee('javascript:alert', false)
        ->assertSee('<strong>bold</strong>', false);
});

it('links CMS buttons to the right page in each language', function () {
    $this->useLocale('de')->get('/de')
        ->assertSee('href="'.url('/de/talent-netzwerk').'"', false)
        ->assertSee('href="'.url('/de/karriere').'"', false);
});

it('links "register your interest" to the contact form with the topic chosen', function () {
    $this->useLocale('en')->get('/en')
        ->assertSee(e(url('/en/contact').'?topic=german_lessons#contact-form'), false);
});

it('builds the public URL of a page for each language', function () {
    expect(cmsPage('about')->publicUrl('de'))->toBe(url('/de/ueber-uns'))
        ->and(cmsPage('home')->publicUrl('en'))->toBe(url('/en'));
});
