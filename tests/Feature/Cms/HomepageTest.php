<?php

use App\Models\Faq;
use App\Models\JobRole;
use App\Models\Page;
use Database\Seeders\ContentSeeder;

it('shows the hero with both buttons, the globe and one H1', function () {
    $html = $this->useLocale('en')->get('/en')
        ->assertOk()
        ->assertSee('We Shape Tomorrow Through People, Data and Technology.')
        ->assertSee('Join the NOBARI Talent Network')
        ->assertSee('Explore Opportunities')
        ->assertSee('data-globe', false)
        ->getContent();

    expect(substr_count($html, '<h1'))->toBe(1);
});

it('only has the globe on the homepage, with its script loaded separately', function () {
    $html = $this->useLocale('en')->get('/en')->assertOk()->getContent();

    // An empty, decorative box: globe.js draws the canvas and the pointers into it.
    expect($html)->toMatch('/<div data-globe class="globe[^"]*" aria-hidden="true"><\/div>/')
        ->and($html)->not->toContain('globe-dots')
        ->and($html)->not->toContain('network-svg');

    $this->get('/en/about')->assertOk()->assertDontSee('data-globe', false);
});

it('shows every homepage section from the brief', function () {
    $this->useLocale('en')->get('/en')
        ->assertSeeInOrder([
            'About NOBARI',
            'Data Processing &amp; Management',
            'Data Analysis',
            'Digital Solutions',
            'Artificial Intelligence',
            'Be part of something that is just beginning.',
            'German Lessons &amp; Talent Development',
            'Explore',
            'Register / Apply',
            'Assessment',
            'What is NOBARI?',
        ], false);
});

it('replaces featured opportunities with a Join prompt when no roles are live', function () {
    $this->useLocale('en')->get('/en')
        ->assertSee('No open roles right now')
        ->assertDontSee('See all opportunities');
});

it('lists featured opportunities when roles are live', function () {
    JobRole::factory()->create(['title' => ['en' => 'Data Analyst'], 'slug' => 'data-analyst']);
    JobRole::factory()->draft()->create(['title' => ['en' => 'Hidden Draft Role']]);

    $this->useLocale('en')->get('/en')
        ->assertSee('Data Analyst')
        ->assertSee('/en/careers/data-analyst', false)
        ->assertDontSee('Hidden Draft Role')
        ->assertSee('See all opportunities')
        ->assertDontSee('No open roles right now');
});

it('shows at most three featured roles, newest first', function () {
    foreach (range(1, 4) as $day) {
        JobRole::factory()->create(['title' => ['en' => "Role {$day}"], 'published_at' => now()->subDays($day)]);
    }

    $this->useLocale('en')->get('/en')
        ->assertSeeInOrder(['Role 1', 'Role 2', 'Role 3'])
        ->assertDontSee('Role 4');
});

it('shows a FAQ teaser limited to four questions', function () {
    $html = $this->useLocale('en')->get('/en')->getContent();

    expect(substr_count($html, '<details class="faq'))->toBe(4);
});

it('has the sticky Join button for phones, hidden until the hero scrolls away', function () {
    $this->useLocale('en')->get('/en')
        ->assertSee('data-sticky-join hidden', false)
        ->assertSee('sm:hidden', false);

    $this->useLocale('en')->get('/en/about')->assertDontSee('data-sticky-join', false);
});

it('ships no Livewire or Turnstile on content pages', function (string $path) {
    $this->useLocale('en')->get($path)
        ->assertDontSee('livewire', false)
        ->assertDontSee('challenges.cloudflare.com', false);
})->with(['/en', '/en/about', '/en/faqs']);

it('lists every published FAQ on the FAQs page as an accordion with FAQPage data', function () {
    Faq::query()->first()->update(['is_published' => false]);
    $hidden = Faq::query()->where('is_published', false)->first()->question;

    $html = $this->useLocale('en')->get('/en/faqs')
        ->assertSee('"@type":"FAQPage"', false)
        ->assertSee('"@type":"Question"', false)
        ->assertDontSee(e($hidden), false)
        ->getContent();

    expect(substr_count($html, '<details class="faq'))->toBe(Faq::query()->where('is_published', true)->count());
});

it('shows FAQs in their sort order', function () {
    $last = Faq::query()->orderByDesc('sort_order')->first();
    $last->update(['sort_order' => 0]);

    $this->useLocale('en')->get('/en/faqs')
        ->assertSeeInOrder([e($last->question), 'What is NOBARI?'], false);
});

it('seeds the page copy from the brief in English with German flagged as missing', function () {
    expect(Page::query()->count())->toBe(6)
        ->and(Faq::query()->count())->toBe(9);

    $about = Page::query()->where('key', 'about')->first();

    expect($about->getTranslation('title', 'de'))->toBe($about->getTranslation('title', 'en'))
        ->and($about->translationStatus('de')->value)->toBe('missing');
});

it('never overwrites edited content when the seeder runs again', function () {
    Page::query()->where('key', 'about')->first()->setTranslation('title', 'en', 'Edited')->save();

    $this->seed(ContentSeeder::class);

    expect(Page::query()->where('key', 'about')->first()->getTranslation('title', 'en'))->toBe('Edited')
        ->and(Page::query()->count())->toBe(6)
        ->and(Faq::query()->count())->toBe(9);
});

it('stacks homepage sections 01 to 03 as sticky scroll cards', function () {
    $html = $this->useLocale('en')->get('/en')->assertOk()->getContent();

    expect(substr_count($html, 'data-stack-cards'))->toBe(1)
        ->and(substr_count($html, 'stack-card-panel'))->toBe(3);

    preg_match('/<div class="stack-cards" data-stack-cards>(.*?)<\/div>\s*<section[^>]*aria-labelledby="section-4"/s', $html, $match);

    expect($match)->not->toBeEmpty()
        ->and($match[1])->toContain('About NOBARI')
        ->and($match[1])->toContain('Data Processing &amp; Management')
        ->and($match[1])->toContain('Be part of something that is just beginning.')
        ->and($match[1])->not->toContain('German Lessons')
        ->and($match[1])->toContain('--stack-index: 0')
        ->and($match[1])->toContain('--stack-index: 2');
});

it('does not stack sections on other pages', function () {
    $this->useLocale('en')->get('/en/about')
        ->assertOk()
        ->assertDontSee('data-stack-cards', false)
        ->assertDontSee('stack-card', false);
});
