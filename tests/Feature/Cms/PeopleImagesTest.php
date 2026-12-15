<?php

use App\Filament\Pages\ManageSettings;
use App\Models\MediaAsset;
use App\Models\Page;
use App\Settings\SiteSettings;
use App\Support\AdminRole;
use App\Support\Content\PeopleImages;
use Filament\Facades\Filament;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

/*
 * Phase 11 addition: photos of people with the background removed. The import
 * command places them only in the homepage's German lessons section and on the
 * admin sign-in page; editors can still pick them for the other
 * sections (hero, text, cards, call to action, page headings), tested below.
 */

beforeEach(function () {
    Storage::fake('public');
});

function personAsset(string $title = 'Team member'): MediaAsset
{
    $asset = MediaAsset::query()->create(['title' => $title, 'alt' => ['en' => "Photo of {$title}", 'de' => "Foto: {$title}"]]);
    $asset->addMedia(UploadedFile::fake()->image('person.png', 300, 500))->toMediaCollection(MediaAsset::COLLECTION);

    return $asset->fresh();
}

/** Sets $changes on the nth block of $type of a page, in English. */
function setBlockData(string $pageKey, string $type, array $changes, int $nth = 0): void
{
    $page = Page::query()->where('key', $pageKey)->firstOrFail();
    $blocks = $page->getTranslation('sections', 'en');
    $index = collect($blocks)->filter(fn ($block) => $block['type'] === $type)->keys()->get($nth);
    $blocks[$index]['data'] = array_merge($blocks[$index]['data'], $changes);
    $page->setTranslation('sections', 'en', $blocks)->save();
}

/** The data of the nth block of $type of a page. */
function blockData(string $pageKey, string $type, string $locale = 'en', int $nth = 0): array
{
    $blocks = Page::query()->where('key', $pageKey)->firstOrFail()->getTranslation('sections', $locale);

    return collect($blocks)->where('type', $type)->values()->get($nth)['data'];
}

describe('the import command', function () {
    beforeEach(fn () => Queue::fake()); // no image variants needed here

    it('adds the photos to the media library once and places them where no image is chosen', function () {
        $this->artisan('content:people-images')->assertSuccessful();
        $this->artisan('content:people-images')->assertSuccessful();

        $assets = MediaAsset::query()->where('title', 'like', PeopleImages::TITLE_PREFIX.'%')->get();
        $id = fn (string $key) => $assets->firstWhere('title', PeopleImages::TITLE_PREFIX.PeopleImages::all()[$key]['title'])->id;

        expect($assets)->toHaveCount(count(PeopleImages::all()))
            ->and($assets->every(fn (MediaAsset $asset) => $asset->image() !== null))->toBeTrue()
            ->and($assets->first()->getTranslation('alt', 'de'))->not->toBe('')
            ->and(blockData('home', 'german_lessons')['image'])->toBe($id('colleagues-tablet'))
            ->and(blockData('home', 'german_lessons', 'de')['image'])->toBe($id('colleagues-tablet'))
            ->and(blockData('home', 'german_lessons')['image_style'])->toBe('people')
            // Only German lessons shows people; every other section stays without a photo.
            ->and(blockData('home', 'hero')['image'] ?? null)->toBeNull()
            ->and(blockData('home', 'cta')['image'] ?? null)->toBeNull()
            ->and(blockData('about', 'page_header')['image'] ?? null)->toBeNull()
            // Neither sign-in page gets a stock photo.
            ->and(app(SiteSettings::class)->auth_image_talent)->toBeNull()
            ->and(app(SiteSettings::class)->auth_image_admin)->toBeNull();
    });

    it('keeps an image an editor already chose', function () {
        $chosen = MediaAsset::query()->create(['title' => 'Our real team']);
        setBlockData('home', 'german_lessons', ['image' => $chosen->id]);

        $this->artisan('content:people-images')->assertSuccessful();

        expect(blockData('home', 'german_lessons')['image'])->toBe($chosen->id);
    });

    it('keeps the photo files in the repository, with their transparency', function () {
        foreach (PeopleImages::all() as $photo) {
            $path = PeopleImages::directory().'/'.$photo['file'];

            expect(file_exists($path))->toBeTrue($photo['file'])
                ->and(file_get_contents($path, length: 30))->toContain('VP8X'); // extended WebP: has an alpha channel
        }
    });
});

describe('the homepage', function () {
    it('shows people in front of the globe in the hero, with the chips', function () {
        setBlockData('home', 'hero', ['image' => personAsset('Front')->id, 'image_secondary' => personAsset('Back')->id]);

        $html = $this->useLocale('en')->get('/en')->assertOk()
            ->assertSee('hero-stage', false)
            ->assertSee('data-globe', false)
            ->assertSee('Photo of Front')
            ->assertSee('Photo of Back')
            ->assertSee(__('ui.people.chips.bridge'))
            ->getContent();

        $hero = str($html)->after('data-hero')->before('</section>')->toString();

        expect(substr_count($hero, '<picture>'))->toBe(2)
            ->and($hero)->toContain('fetchpriority="high"');
    });

    it('keeps the globe and its chips, without people, when no photo is chosen', function () {
        $html = $this->useLocale('en')->get('/en')
            ->assertOk()
            ->assertSee('hero-stage', false)
            ->assertSee('data-globe', false)
            ->assertSee(__('ui.people.chips.bridge'))
            ->getContent();

        $hero = str($html)->after('data-hero')->before('</section>')->toString();

        expect($hero)->not->toContain('hero-people')
            ->and($hero)->not->toContain('<picture>');
    });

    it('shows a person beside a text section, a cards section and the closing call to action', function () {
        setBlockData('home', 'text', ['image' => personAsset('Text person')->id]);
        setBlockData('home', 'cards', ['image' => personAsset('Cards person')->id]);
        setBlockData('home', 'cta', ['image' => personAsset('Cta people')->id]);

        $this->useLocale('en')->get('/en')->assertOk()
            ->assertSee('block-person block-person-end', false)
            ->assertSee('block-person block-person-start', false)
            ->assertSee('cta-band', false)
            ->assertSee('Photo of Text person')
            ->assertSee('Photo of Cards person')
            ->assertSee('Photo of Cta people');
    });

    it('puts the German lessons people beside the chat, or a photo instead of it', function () {
        setBlockData('home', 'german_lessons', ['image' => personAsset('Learners')->id, 'image_style' => 'people']);

        $this->useLocale('en')->get('/en')
            ->assertSee('lesson-stage', false)
            ->assertSee('data-lesson-chat', false)
            ->assertSee('Photo of Learners');

        setBlockData('home', 'german_lessons', ['image_style' => 'photo']);

        $this->useLocale('en')->get('/en')
            ->assertDontSee('lesson-stage', false)
            ->assertDontSee('data-lesson-chat', false)
            ->assertSee('Photo of Learners');
    });

    it('skips a photo that was deleted from the media library', function () {
        $asset = personAsset('Gone');
        setBlockData('home', 'text', ['image' => $asset->id]);
        $asset->delete();

        $this->useLocale('en')->get('/en')
            ->assertOk()
            ->assertDontSee('block-person', false);
    });
});

it('shows a person in a page heading', function () {
    setBlockData('about', 'page_header', ['image' => personAsset('About team')->id]);

    $this->useLocale('en')->get('/en/about')
        ->assertOk()
        ->assertSee('header-person', false)
        ->assertSee('Photo of About team');
});

describe('the sign-in pages', function () {
    it('shows the chosen photo beside the talent login and password pages', function () {
        $settings = app(SiteSettings::class);
        $settings->auth_image_talent = personAsset('Talent')->id;
        $settings->save();

        foreach ([['en', 'account_login'], ['en', 'account_forgot'], ['de', 'account_login']] as [$locale, $page]) {
            $this->useLocale($locale)->get(accountUrl($page, $locale))
                ->assertOk()
                ->assertSee('auth-visual', false)
                ->assertSee($locale === 'de' ? 'Foto: Talent' : 'Photo of Talent'); // alt text in the page's language
        }
    });

    it('shows the NOBARI panel on the talent login when no photo is chosen', function () {
        $this->useLocale('en')->get(accountUrl('account_login'))->assertOk()
            ->assertDontSee('auth-visual', false)
            ->assertSee('auth-showcase', false);
    });

    it('shows no photo on the admin sign-in form when none is chosen', function () {
        $this->get('/admin/login')->assertOk()->assertDontSee('auth-visual', false);
    });

    it('shows the chosen photo beside the admin sign-in form', function () {
        $settings = app(SiteSettings::class);
        $settings->auth_image_admin = personAsset('Admin team')->id;
        $settings->save();

        $this->get('/admin/login')
            ->assertOk()
            ->assertSee('auth-visual', false)
            ->assertSee('Photo of Admin team');
    });

    it('lets a super_admin choose the sign-in photos in Settings', function () {
        Filament::setCurrentPanel('admin');
        $this->actingAs(staffUser(AdminRole::SuperAdmin));
        $talent = personAsset('Talent');
        $admin = personAsset('Admin');

        Livewire::test(ManageSettings::class)
            ->assertSee(__('admin.settings.sections.auth_images'))
            ->fillForm(['auth_image_talent' => $talent->id, 'auth_image_admin' => $admin->id])
            ->call('save')
            ->assertHasNoFormErrors();

        expect(app(SiteSettings::class)->auth_image_talent)->toBe($talent->id)
            ->and(app(SiteSettings::class)->auth_image_admin)->toBe($admin->id);
    });
});
