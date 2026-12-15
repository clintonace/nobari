<?php

namespace App\Support\Content;

use App\Models\MediaAsset;
use App\Models\Page;

/**
 * Photos of people with their background removed (Phase 11 addition), used
 * in the homepage's German lessons section until real photos of the NOBARI
 * team and talents replace them. The rest of the set is in the media library
 * for editors to place where they want, including the sign-in pages
 * (Settings → "Sign-in page photos").
 *
 * - The files are in database/seeders/images/people (WebP with transparency).
 *   They are free-licence photos from Pexels (https://www.pexels.com/license/):
 *   free for commercial use, no credit required. The source of each is below.
 * - import() adds them to the media library (Admin → Media library) once.
 * - place() puts them on the pages where no image is chosen yet.
 *   An image an editor already picked is never replaced.
 *
 * Run both with: php artisan content:people-images
 */
final class PeopleImages
{
    /** The prefix of their titles in the media library, so they are easy to find and replace. */
    public const TITLE_PREFIX = 'People · ';

    /**
     * @return array<string, array{file: string, title: string, alt: array{en: string, de: string}, source: string}>
     */
    public static function all(): array
    {
        return [
            'hero-woman' => [
                'file' => 'hero-woman.webp',
                'title' => 'Professional woman in a teal blazer',
                'alt' => [
                    'en' => 'A smiling professional woman in a teal blazer, arms crossed',
                    'de' => 'Eine lächelnde Fachkraft in einem petrolfarbenen Blazer mit verschränkten Armen',
                ],
                'source' => 'https://www.pexels.com/photo/woman-with-arms-crossed-11302135/',
            ],
            'hero-man' => [
                'file' => 'hero-man.webp',
                'title' => 'Professional man in a dark suit',
                'alt' => [
                    'en' => 'A smiling professional man in a dark suit and tie',
                    'de' => 'Ein lächelnder Mann in dunklem Anzug mit Krawatte',
                ],
                'source' => 'https://www.pexels.com/photo/man-in-black-suit-smiling-at-the-camera-7821743/',
            ],
            'woman-white-shirt' => [
                'file' => 'woman-white-shirt.webp',
                'title' => 'Woman in a white shirt',
                'alt' => [
                    'en' => 'A smiling woman with long braids in a white shirt',
                    'de' => 'Eine lächelnde Frau mit langen Zöpfen in einer weißen Bluse',
                ],
                'source' => 'https://www.pexels.com/photo/portrait-of-a-smiling-woman-in-a-shirt-16306778/',
            ],
            'man-white-shirt' => [
                'file' => 'man-white-shirt.webp',
                'title' => 'Man in a white shirt',
                'alt' => [
                    'en' => 'A smiling man in a white shirt, arms crossed',
                    'de' => 'Ein lächelnder Mann im weißen Hemd mit verschränkten Armen',
                ],
                'source' => 'https://www.pexels.com/photo/portrait-of-man-in-white-shirt-4872076/',
            ],
            'man-white-tee' => [
                'file' => 'man-white-tee.webp',
                'title' => 'Young man in a white T-shirt',
                'alt' => [
                    'en' => 'A cheerful young man in a white T-shirt',
                    'de' => 'Ein fröhlicher junger Mann im weißen T-Shirt',
                ],
                'source' => 'https://www.pexels.com/photo/man-in-a-white-crew-neck-shirt-smiling-while-looking-at-the-camera-8498700/',
            ],
            'colleagues-tablet' => [
                'file' => 'colleagues-tablet.webp',
                'title' => 'Two colleagues with a tablet',
                'alt' => [
                    'en' => 'Two colleagues, a woman and a man, talking over a tablet',
                    'de' => 'Zwei Kollegen, eine Frau und ein Mann, im Gespräch über einem Tablet',
                ],
                'source' => 'https://www.pexels.com/photo/employees-standing-while-looking-at-each-other-6592560/',
            ],
            'young-team' => [
                'file' => 'young-team.webp',
                'title' => 'Young team standing together',
                'alt' => [
                    'en' => 'A young team standing side by side, arms linked',
                    'de' => 'Ein junges Team steht Seite an Seite, Arm in Arm',
                ],
                'source' => 'https://www.pexels.com/photo/group-of-people-standing-together-8553330/',
            ],
            'business-team' => [
                'file' => 'business-team.webp',
                'title' => 'Team of professionals with folders',
                'alt' => [
                    'en' => 'A team of five professionals in business clothes holding folders',
                    'de' => 'Ein Team aus fünf Fachkräften in Businesskleidung mit Mappen',
                ],
                'source' => 'https://www.pexels.com/photo/group-of-people-happily-standing-while-holding-folders-8124232/',
            ],
            'woman-laptop' => [
                'file' => 'woman-laptop.webp',
                'title' => 'Woman working on a laptop',
                'alt' => [
                    'en' => 'A smiling woman sitting with a laptop',
                    'de' => 'Eine lächelnde Frau sitzt mit einem Laptop',
                ],
                'source' => 'https://www.pexels.com/photo/confident-businesswoman-working-on-laptop-37091310/',
            ],
        ];
    }

    /**
     * Where each photo goes: [page key, block type, nth block of that type (0 = first), field].
     *
     * @return list<array{0: string, 1: string, 2: int, 3: string, 4: string}>
     */
    public static function placements(): array
    {
        return [
            // Only the homepage's German lessons section shows people. The other
            // photos stay in the media library for editors to use where they want.
            ['home', 'german_lessons', 0, 'image', 'colleagues-tablet'],
        ];
    }

    public static function directory(): string
    {
        return database_path('seeders/images/people');
    }

    /**
     * Adds the photos to the media library, once (found again by title).
     *
     * @return array<string, int> photo key => MediaAsset id
     */
    public static function import(): array
    {
        $ids = [];

        foreach (self::all() as $key => $photo) {
            $title = self::TITLE_PREFIX.$photo['title'];
            $asset = MediaAsset::query()->where('title', $title)->first();

            if (! $asset) {
                $asset = MediaAsset::query()->create(['title' => $title, 'alt' => $photo['alt']]);
                $asset->addMedia(self::directory().'/'.$photo['file'])
                    ->preservingOriginal()
                    ->toMediaCollection(MediaAsset::COLLECTION);
            }

            $ids[$key] = $asset->id;
        }

        return $ids;
    }

    /**
     * Puts the photos where no image is chosen yet, in every language.
     *
     * @param  array<string, int>  $ids  photo key => MediaAsset id (from import())
     * @return int how many places were filled
     */
    public static function place(array $ids): int
    {
        $filled = 0;

        foreach (collect(self::placements())->groupBy(0) as $pageKey => $placements) {
            $page = Page::query()->where('key', $pageKey)->first();

            if (! $page) {
                continue;
            }

            $changed = false;

            foreach (array_keys($page->getTranslations('sections')) as $locale) {
                $blocks = $page->getTranslation('sections', $locale, false);

                if (! is_array($blocks)) {
                    continue;
                }

                foreach ($placements as [, $type, $nth, $field, $photo]) {
                    $index = collect($blocks)->filter(fn ($block) => ($block['type'] ?? null) === $type)->keys()->get($nth);

                    if ($index === null || filled($blocks[$index]['data'][$field] ?? null) || ! isset($ids[$photo])) {
                        continue;
                    }

                    $blocks[$index]['data'][$field] = $ids[$photo];

                    if ($type === 'german_lessons') {
                        $blocks[$index]['data']['image_style'] ??= 'people';
                    }

                    $changed = true;
                    $filled++;
                }

                $page->setTranslation('sections', $locale, $blocks);
            }

            if ($changed) {
                $page->save();
            }
        }

        return $filled;
    }
}
