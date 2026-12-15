<?php

use App\Filament\Resources\Pages\PageResource;
use App\Filament\Resources\Pages\Pages\EditPage;
use App\Models\MediaAsset;
use App\Models\Page;
use App\Support\AdminRole;
use App\Support\Content\GermanLessonsSection;
use App\Support\Navigation;
use App\Support\PageStatus;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

/*
 * Phase 11 addition: the German Lessons page became a section of the
 * homepage (blocks/german_lessons), with a German team chat, illustrated
 * points and phrase cards that flip.
 */

function homePage(): Page
{
    return Page::query()->where('key', 'home')->firstOrFail();
}

/** @return array<string, mixed> the homepage's german_lessons block data in $locale */
function germanLessonsBlock(string $locale = 'en'): array
{
    return collect(homePage()->getTranslation('sections', $locale))->firstWhere('type', 'german_lessons')['data'];
}

function setGermanLessonsData(array $changes, string $locale = 'en'): void
{
    $page = homePage();
    $sections = collect($page->getTranslation('sections', $locale))
        ->map(fn (array $block) => $block['type'] === 'german_lessons'
            ? ['type' => 'german_lessons', 'data' => array_merge($block['data'], $changes)]
            : $block)
        ->all();
    $page->setTranslation('sections', $locale, $sections)->save();
}

function runMoveMigration(): void
{
    (require database_path('migrations/2026_12_13_110000_move_german_lessons_to_home.php'))->up();
}

/** Puts the database back as it was before the move: a teaser on the homepage and the page itself. */
function restoreOldGermanLessonsPage(string $englishHeading, string $germanHeading): void
{
    $page = homePage();

    foreach (['en' => $englishHeading, 'de' => $germanHeading] as $locale => $heading) {
        $sections = collect($page->getTranslation('sections', $locale))
            ->map(fn (array $block) => $block['type'] === 'german_lessons'
                ? ['type' => 'text', 'data' => [
                    'label' => 'German Lessons & Talent Development',
                    'heading' => $heading,
                    'body' => GermanLessonsSection::data('en')['body'],
                    'highlights' => [],
                    'link_label' => 'About German lessons',
                    'link_target' => 'german_lessons',
                ]]
                : $block)
            ->all();
        $page->setTranslation('sections', $locale, $sections);
    }
    $page->save();

    Page::query()->create([
        'key' => 'german_lessons',
        'title' => ['en' => 'German Lessons', 'de' => 'German Lessons'],
        'meta_title' => ['en' => 'German Lessons', 'de' => 'German Lessons'],
        'meta_description' => ['en' => 'German lessons at NOBARI.', 'de' => 'German lessons at NOBARI.'],
        'sections' => ['en' => [['type' => 'page_header', 'data' => ['heading' => 'German Lessons']]]],
        'status' => PageStatus::Published,
    ]);

    $faqs = Page::query()->where('key', 'faqs')->firstOrFail();
    $sections = $faqs->getTranslation('sections', 'en');
    $sections[] = ['type' => 'cta', 'data' => ['heading' => 'Lessons?', 'button_label' => 'Read more', 'button_target' => 'german_lessons']];
    $faqs->setTranslation('sections', 'en', $sections)->save();
}

describe('the old page', function () {
    it('redirects its old address to the homepage section, permanently', function (string $locale, string $path) {
        $this->useLocale($locale)->get($path)
            ->assertStatus(301)
            ->assertRedirect(url("/{$locale}").'#german-lessons');
    })->with([
        ['en', '/en/german-lessons'],
        ['de', '/de/deutschkurse'],
    ]);

    it('is no longer a page, a nav link or in the sitemap', function () {
        expect(Page::query()->where('key', 'german_lessons')->exists())->toBeFalse()
            ->and(Navigation::allPages())->not->toContain('german_lessons');

        $this->useLocale('en')->get('/en/about')->assertOk()->assertDontSee('/en/german-lessons', false);
        $this->get('/sitemap-en.xml')->assertOk()->assertDontSee('german-lessons', false);
    });
});

describe('the homepage section', function () {
    it('shows the text, the German team chat, the illustrations and the phrase cards', function () {
        $html = $this->useLocale('en')->get('/en')
            ->assertOk()
            ->assertSee('id="german-lessons"', false)
            ->assertSee('German lessons for working with German-speaking teams')
            ->assertSee('data-lesson-chat', false)
            ->assertSee('<p lang="de"', false)
            ->assertSee('Guten Morgen! Kurzes Stand-up um 10?')
            ->assertSee('Good morning! Quick stand-up at 10?')
            ->assertSee('Show in English')
            ->assertSee('illustration-talk', false)
            ->assertSee('illustration-team', false)
            ->assertSee('illustration-growth', false)
            ->assertSee('Phrases you will use at work')
            ->assertSee('Können Sie das bitte wiederholen?')
            ->assertSee('Tap a card to see what it means.')
            ->getContent();

        expect(substr_count($html, 'data-phrase-card'))->toBe(4)
            ->and(substr_count($html, 'aria-pressed="false"'))->toBeGreaterThanOrEqual(5);
    });

    it('links "register your interest" to the contact form with the German lessons topic', function (string $locale) {
        $this->useLocale($locale)->get("/{$locale}")
            ->assertSee(e(route('contact', ['topic' => 'german_lessons']).'#contact-form'), false)
            ->assertSee(GermanLessonsSection::data($locale)['button_label']);
    })->with('locales');

    it('is in German on the German homepage', function () {
        $de = GermanLessonsSection::data('de');

        $this->useLocale('de')->get('/de')
            ->assertOk()
            ->assertSee(e($de['heading']), false)
            ->assertSee('Auf Englisch zeigen')
            ->assertSee('Tippen Sie auf eine Karte, um die Bedeutung zu sehen.')
            ->assertSee(e($de['phrases'][0]['meaning']), false);
    });

    it('shows a photo from the media library instead of the chat when one is chosen', function () {
        Storage::fake('public');
        $asset = MediaAsset::query()->create(['title' => 'German lesson', 'alt' => ['en' => 'A German lesson at NOBARI']]);
        $asset->addMedia(UploadedFile::fake()->image('lesson.jpg', 1600, 1000))->toMediaCollection(MediaAsset::COLLECTION);

        setGermanLessonsData(['image' => $asset->id]);

        $this->useLocale('en')->get('/en')
            ->assertSee('<picture>', false)
            ->assertSee('A German lesson at NOBARI')
            ->assertDontSee('data-lesson-chat', false);
    });

    it('leaves out empty parts and falls back to a known picture', function () {
        setGermanLessonsData([
            'highlights' => [['illustration' => 'unknown', 'title' => 'Only one', 'text' => null]],
            'phrases' => [],
            'button_label' => null,
        ]);

        $html = $this->useLocale('en')->get('/en')->assertOk()->getContent();
        $section = str($html)->after('id="german-lessons"')->before('</section>')->toString();

        expect($section)->toContain('Only one')
            ->and($section)->toContain('illustration-talk')
            ->and($section)->not->toContain('illustration-growth')
            ->and($section)->not->toContain('data-phrase-card')
            ->and($section)->not->toContain('topic=german_lessons');
    });

    it('keeps its anchor below the sticky header', function () {
        $html = $this->useLocale('en')->get('/en')->getContent();

        expect($html)->toMatch('/<section id="german-lessons" class="[^"]*scroll-mt-28/');
    });
});

describe('the admin', function () {
    beforeEach(fn () => $this->actingAs(staffUser(AdminRole::ContentEditor)));

    it('edits the section as a block of the homepage', function () {
        $this->get(PageResource::getUrl('edit', ['record' => homePage()]))
            ->assertOk()
            ->assertSee(__('admin.blocks.german_lessons'));
    });

    it('saves the homepage with the section unchanged', function () {
        $before = germanLessonsBlock('en');

        Livewire::test(EditPage::class, ['record' => homePage()->getRouteKey()])
            ->call('save')
            ->assertHasNoFormErrors();

        $after = germanLessonsBlock('en');

        expect($after['heading'])->toBe($before['heading'])
            ->and($after['phrases'])->toHaveCount(4)
            ->and(collect($after['highlights'])->pluck('illustration')->all())->toBe(['talk', 'team', 'growth'])
            ->and($after['button_target'])->toBe('contact:german_lessons');
    });
});

describe('the move from the old page', function () {
    it('turns the homepage teaser into the section, keeping edited text', function () {
        restoreOldGermanLessonsPage('Learn German with us', GermanLessonsSection::data('en')['heading']);

        runMoveMigration();

        $en = germanLessonsBlock('en');
        $de = germanLessonsBlock('de');

        // English: the editor's heading stays; the new parts are added.
        expect($en['heading'])->toBe('Learn German with us')
            ->and($en['phrases'])->toHaveCount(4)
            ->and($en['button_target'])->toBe('contact:german_lessons')
            // German still had the English placeholder: it gets the German text.
            ->and($de['heading'])->toBe(GermanLessonsSection::data('de')['heading'])
            ->and($de['label'])->toBe(GermanLessonsSection::data('de')['label'])
            ->and(collect(homePage()->getTranslation('sections', 'en'))->where('type', 'text')->pluck('data.link_target'))->not->toContain('german_lessons');
    });

    it('keeps a German heading an editor already translated', function () {
        restoreOldGermanLessonsPage(GermanLessonsSection::data('en')['heading'], 'Deutsch lernen mit NOBARI');

        runMoveMigration();

        expect(germanLessonsBlock('de')['heading'])->toBe('Deutsch lernen mit NOBARI');
    });

    it('deletes the old page and points other links to the contact form', function () {
        restoreOldGermanLessonsPage('Learn German with us', 'Deutsch lernen');

        runMoveMigration();

        $cta = collect(Page::query()->where('key', 'faqs')->firstOrFail()->getTranslation('sections', 'en'))->last();

        expect(Page::query()->where('key', 'german_lessons')->exists())->toBeFalse()
            ->and($cta['data']['button_target'])->toBe('contact:german_lessons');
    });

    it('can run twice without adding the section again', function () {
        restoreOldGermanLessonsPage('Learn German with us', 'Deutsch lernen');

        runMoveMigration();
        runMoveMigration();

        expect(collect(homePage()->getTranslation('sections', 'en'))->where('type', 'german_lessons'))->toHaveCount(1);
    });
});
