<?php

use App\Models\MediaAsset;
use App\Models\Page;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('public');
});

function uploadedAsset(int $width = 2000, int $height = 1200): MediaAsset
{
    $asset = MediaAsset::query()->create([
        'title' => 'Team at work',
        'alt' => ['en' => 'The NOBARI team at work', 'de' => 'Das NOBARI-Team bei der Arbeit'],
    ]);

    $asset->addMedia(UploadedFile::fake()->image('team.jpg', $width, $height))
        ->toMediaCollection(MediaAsset::COLLECTION);

    return $asset->fresh();
}

it('makes compressed WebP (and AVIF where supported) variants at every width', function () {
    $media = uploadedAsset()->image();

    foreach (array_keys(MediaAsset::formats()) as $format) {
        foreach (MediaAsset::WIDTHS as $width) {
            $conversion = MediaAsset::conversionName($format, $width);

            expect($media->hasGeneratedConversion($conversion))->toBeTrue("{$conversion} missing")
                ->and(Storage::disk('public')->exists($media->getPathRelativeToRoot($conversion)))->toBeTrue();
        }
    }

    expect(array_keys(MediaAsset::formats()))->toContain('webp');
});

it('really converts the format and shrinks the image', function () {
    $media = uploadedAsset()->image();

    $path = Storage::disk('public')->path($media->getPathRelativeToRoot('webp-960'));
    [$width, , $type] = getimagesize($path);

    expect($type)->toBe(IMAGETYPE_WEBP)
        ->and($width)->toBe(960);
});

it('makes a 1200 × 630 share image', function () {
    $media = uploadedAsset()->image();

    [$width, $height] = getimagesize(Storage::disk('public')->path($media->getPathRelativeToRoot('og')));

    expect([$width, $height])->toBe([1200, 630]);
});

it('stores the original size for width and height attributes', function () {
    $asset = uploadedAsset(1800, 900);

    expect($asset->width())->toBe(1800)->and($asset->height())->toBe(900);
});

it('never upscales: no variant wider than the original', function () {
    $media = uploadedAsset(700, 400)->image();

    [$width] = getimagesize(Storage::disk('public')->path($media->getPathRelativeToRoot('webp-1600')));

    expect($width)->toBe(700);
});

it('renders a <picture> with sources, width, height and lazy loading', function () {
    $asset = uploadedAsset(1800, 900);

    $html = Blade::render('<x-picture :asset="$asset" sizes="100vw" />', ['asset' => $asset]);

    expect($html)->toContain('<picture>')
        ->toContain('type="image/webp"')
        ->toContain('960w')
        ->toContain('width="1800"')
        ->toContain('height="900"')
        ->toContain('loading="lazy"')
        ->toContain('alt="The NOBARI team at work"')
        ->not->toContain('1600w"'.PHP_EOL);
});

it('loads the LCP image eagerly with high priority', function () {
    $html = Blade::render('<x-picture :asset="$asset" priority />', ['asset' => uploadedAsset()]);

    expect($html)->toContain('fetchpriority="high"')->not->toContain('loading="lazy"');
});

it('translates the alternative text', function () {
    app()->setLocale('de');

    expect(uploadedAsset()->alt)->toBe('Das NOBARI-Team bei der Arbeit');
});

it('uses a page\'s share image for Open Graph and X cards', function () {
    $asset = uploadedAsset();
    Page::query()->where('key', 'about')->first()->update(['share_image_id' => $asset->id]);

    $this->useLocale('en')->get('/en/about')
        ->assertSee('<meta property="og:image" content="'.$asset->image()->getFullUrl('og').'">', false)
        ->assertSee('<meta name="twitter:card" content="summary_large_image">', false);
});

it('shows an image block from the library on a page', function () {
    $asset = uploadedAsset();
    $page = Page::query()->where('key', 'about')->first();
    $sections = $page->getTranslation('sections', 'en');
    $sections[] = ['type' => 'image', 'data' => ['image' => $asset->id, 'caption' => 'Our office', 'width' => 'wide']];
    $page->setTranslation('sections', 'en', $sections)->save();

    $this->useLocale('en')->get('/en/about')
        ->assertSee('<picture>', false)
        ->assertSee('Our office');
});

it('detaches the share image when it is deleted from the library', function () {
    $asset = uploadedAsset();
    $page = Page::query()->where('key', 'about')->first();
    $page->update(['share_image_id' => $asset->id]);

    $asset->delete();

    expect($page->fresh()->share_image_id)->toBeNull();
    $this->useLocale('en')->get('/en/about')->assertOk();
});
