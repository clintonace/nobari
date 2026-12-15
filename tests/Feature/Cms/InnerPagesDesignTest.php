<?php

use App\Models\Faq;
use App\Models\MediaAsset;
use App\Models\Page;
use App\Support\Content\PeopleImages;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/*
| Phase 11 redesign of the inner pages (About, What we do, Why NOBARI, FAQs,
| Contact): the page opening with its network drawing and "On this page" card,
| the editorial and statement text sections, the bento cards, the FAQs aside
| and the contact rows. The homepage's stacked cards keep their own look.
| Also: the stock photos of people are taken off every page but the
| homepage's German lessons section.
*/

function pageHtml(string $key, string $locale = 'en'): string
{
    return test()->useLocale($locale)->get(localizedPath($key, $locale))->assertOk()->getContent();
}

describe('the page opening', function () {
    it('keeps the heading as one piece of text, with the drawing beside it', function () {
        $html = pageHtml('about');

        expect($html)
            ->toContain('<h1 id="page-title" class="page-hero-title mt-6 font-bold text-fg">We are not simply building a company. We are shaping the future.</h1>')
            ->toContain('class="page-hero-art"')
            ->and(substr_count($html, '<h1'))->toBe(1);
    });

    it('links to the sections further down the page', function (string $locale) {
        $html = pageHtml('about', $locale);
        $toc = str($html)->after('class="page-toc')->before('</nav>')->toString();

        expect($toc)
            ->toContain(__('ui.page.on_this_page', [], $locale))
            ->toContain('href="#section-1"')
            ->toContain('href="#section-2"')
            ->toContain('href="#section-3"')
            ->and($html)->toContain('id="section-1"')
            ->and($html)->toContain('id="section-2"')
            ->and($html)->toContain('id="section-3"');
    })->with('locales');

    it('leaves the card out when there is only one section to link to', function () {
        expect(pageHtml('contact'))->not->toContain('class="page-toc');
    });

    it('shows a photo of people instead, when an editor chose one', function () {
        Storage::fake('public');
        $asset = MediaAsset::query()->create(['title' => 'Our team', 'alt' => ['en' => 'Our team', 'de' => 'Unser Team']]);
        $asset->addMedia(UploadedFile::fake()->image('team.png', 300, 500))->toMediaCollection(MediaAsset::COLLECTION);

        $page = Page::query()->where('key', 'about')->firstOrFail();
        $blocks = $page->getTranslation('sections', 'en');
        $blocks[0]['data']['image'] = $asset->id;
        $page->setTranslation('sections', 'en', $blocks)->save();

        $html = pageHtml('about');

        expect($html)->toContain('header-person')
            ->not->toContain('class="page-hero-art"')
            ->not->toContain('class="page-toc');
    });
});

describe('the text sections', function () {
    it('alternates an editorial and a statement look, with the text intact', function () {
        $html = pageHtml('about');

        expect($html)
            ->toContain('text-editorial grid')
            ->toContain('text-statement grid')
            ->toContain('>From data to solutions</h2>')
            ->toContain('>People make the difference.</h2>')
            ->and(substr_count($html, 'data-reveal'))->toBeGreaterThanOrEqual(3);
    });

    it('turns the highlights into a grid of statements', function () {
        $html = pageHtml('why_nobari');

        expect($html)->toContain('class="statement-grid mt-10"')
            ->toContain('We do more than process data.')
            ->toContain('We shape the future.');
    });

    it('leaves the homepage stacked cards as they were', function () {
        $html = $this->useLocale('en')->get('/en')->assertOk()->getContent();

        expect($html)->toContain('stack-card-panel')
            ->not->toContain('text-editorial')
            ->not->toContain('class="bento');
    });
});

describe('the cards', function () {
    it('shows the areas of work as bento cards', function () {
        $html = pageHtml('what_we_do');

        expect(substr_count($html, 'class="bento-card glass reveal-item"'))->toBe(4)
            ->and($html)->toContain('Data Processing &amp; Management')
            ->and($html)->toContain('data-spotlight');
    });
});

describe('the FAQs page', function () {
    it('shows how many questions it answers and where to ask another', function (string $locale) {
        $html = pageHtml('faqs', $locale);
        $count = Faq::query()->where('is_published', true)->count();

        expect($html)
            ->toContain('<span class="faq-count">'.$count.'</span>')
            ->toContain(e(trans_choice('ui.faqs.count', $count, [], $locale)))
            ->toContain(e(__('ui.faqs.ask_link', [], $locale)))
            ->toContain('href="'.url(localizedPath('contact', $locale)).'"');
    })->with('locales');

    it('keeps the homepage teaser with its heading, without the count', function () {
        $html = $this->useLocale('en')->get('/en')->assertOk()->getContent();

        expect($html)->not->toContain('faq-aside')
            ->toContain('Questions talents ask');
    });
});

it('shows the contact details as rows beside the form', function () {
    $html = pageHtml('contact');

    expect($html)->toContain('class="contact-rows mt-8"')
        ->toContain('href="mailto:info@nobari.local" class="contact-row-value"');
});

it('takes the stock photos of people off every page but German lessons', function () {
    $person = MediaAsset::query()->create(['title' => PeopleImages::TITLE_PREFIX.'Someone']);
    $office = MediaAsset::query()->create(['title' => 'Our office']);

    $set = function (string $key, string $type, array $changes): void {
        $page = Page::query()->where('key', $key)->firstOrFail();
        foreach (['en', 'de'] as $locale) {
            $blocks = $page->getTranslation('sections', $locale);
            $index = collect($blocks)->search(fn ($block) => $block['type'] === $type);
            $blocks[$index]['data'] = array_merge($blocks[$index]['data'], $changes);
            $page->setTranslation('sections', $locale, $blocks);
        }
        $page->save();
    };

    $set('home', 'hero', ['image' => $person->id, 'image_secondary' => $person->id]);
    $set('home', 'german_lessons', ['image' => $person->id]);
    $set('about', 'page_header', ['image' => $person->id]);
    $set('what_we_do', 'page_header', ['image' => $office->id]);

    (require database_path('migrations/2026_12_14_120000_remove_people_photos_from_pages.php'))->up();

    $data = fn (string $key, string $type, string $locale = 'en') => collect(Page::query()->where('key', $key)->firstOrFail()->getTranslation('sections', $locale))
        ->firstWhere('type', $type)['data'];

    expect($data('home', 'hero')['image'])->toBeNull()
        ->and($data('home', 'hero', 'de')['image_secondary'])->toBeNull()
        ->and($data('about', 'page_header', 'de')['image'])->toBeNull()
        ->and($data('home', 'german_lessons')['image'])->toBe($person->id)
        ->and($data('home', 'german_lessons', 'de')['image'])->toBe($person->id)
        ->and($data('what_we_do', 'page_header')['image'])->toBe($office->id)
        ->and(MediaAsset::query()->find($person->id))->not->toBeNull();
});
