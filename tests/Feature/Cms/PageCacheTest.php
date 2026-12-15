<?php

use App\Filament\Resources\Faqs\Pages\ListFaqs;
use App\Models\Faq;
use App\Models\MediaAsset;
use App\Models\Page;
use App\Settings\SiteSettings;
use App\Support\AdminRole;
use App\Support\PageCache;
use App\Support\PageStatus;
use Livewire\Livewire;

function aboutHeading(string $heading): void
{
    $page = Page::query()->where('key', 'about')->firstOrFail();
    $sections = $page->getTranslation('sections', 'en');
    $sections[0]['data']['heading'] = $heading;
    $page->setTranslation('sections', 'en', $sections)->save();
}

it('caches content pages for guests', function () {
    $this->useLocale('en')->get('/en/about')->assertHeader('X-Page-Cache', 'miss');
    $this->useLocale('en')->get('/en/about')->assertHeader('X-Page-Cache', 'hit')->assertOk();
});

it('serves the cached copy until content changes', function () {
    $this->useLocale('en')->get('/en/about');

    // Change the database behind the model's back: no events, so the cache is not cleared.
    Page::query()->where('key', 'about')->update(['status' => PageStatus::Draft->value]);

    $this->useLocale('en')->get('/en/about')->assertOk()->assertHeader('X-Page-Cache', 'hit');
});

it('clears the cache when a page is saved, so edits show immediately', function () {
    $this->useLocale('en')->get('/en/about');

    aboutHeading('Freshly edited heading');

    $this->useLocale('en')->get('/en/about')
        ->assertHeader('X-Page-Cache', 'miss')
        ->assertSee('Freshly edited heading');
});

it('clears the cache when a page is unpublished', function () {
    $this->useLocale('en')->get('/en/about')->assertOk();

    Page::query()->where('key', 'about')->first()->update(['status' => PageStatus::Draft]);

    $this->useLocale('en')->get('/en/about')->assertNotFound();
});

it('clears the cache when an FAQ changes', function () {
    $this->useLocale('en')->get('/en/faqs');

    Faq::query()->first()->setTranslation('question', 'en', 'A changed question?')->save();

    $this->useLocale('en')->get('/en/faqs')->assertSee('A changed question?');
});

it('clears the cache when FAQs are reordered by drag and drop', function () {
    $this->actingAs(staffUser(AdminRole::ContentEditor));
    PageCache::store()->put('page:test', ['content' => 'x', 'type' => 'text/html']);

    $order = Faq::query()->orderByDesc('sort_order')->pluck('id')->map(fn ($id) => (string) $id)->all();

    Livewire::test(ListFaqs::class)->call('reorderTable', $order);

    expect(PageCache::store()->get('page:test'))->toBeNull()
        ->and(Faq::query()->orderBy('sort_order')->first()->id)->toBe((int) $order[0]);
});

it('clears the cache when the site settings are saved', function () {
    $this->useLocale('en')->get('/en/about');

    $settings = app(SiteSettings::class);
    $settings->contact_email = 'new-inbox@nobari.test';
    $settings->save();

    $this->useLocale('en')->get('/en/about')->assertSee('new-inbox@nobari.test');
});

it('clears the cache when a media item changes', function () {
    PageCache::store()->put('page:test', ['content' => 'x', 'type' => 'text/html']);

    MediaAsset::query()->create(['title' => 'Team photo']);

    expect(PageCache::store()->get('page:test'))->toBeNull();
});

it('never caches for signed-in staff', function () {
    $this->actingAs(staffUser(AdminRole::ContentEditor))
        ->useLocale('en')
        ->get('/en/about')
        ->assertHeaderMissing('X-Page-Cache');
});

it('never caches URLs with a query string', function () {
    $this->useLocale('en')->get('/en/about?utm_source=linkedin')->assertHeaderMissing('X-Page-Cache');
});

it('keeps the cache short when a page is scheduled to publish soon', function () {
    Page::query()->where('key', 'about')->first()->update(['published_at' => now()->addMinutes(5)]);

    expect(PageCache::ttl())->toBeLessThanOrEqual(300)->toBeGreaterThan(0);
});

it('can be switched off', function () {
    config(['page-cache.enabled' => false]);

    $this->useLocale('en')->get('/en/about')->assertHeaderMissing('X-Page-Cache');
});

it('can be cleared from the command line', function () {
    PageCache::store()->put('page:test', ['content' => 'x', 'type' => 'text/html']);

    $this->artisan('page-cache:clear')->assertSuccessful();

    expect(PageCache::store()->get('page:test'))->toBeNull();
});
