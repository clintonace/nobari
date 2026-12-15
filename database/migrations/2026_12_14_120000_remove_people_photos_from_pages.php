<?php

use App\Support\Content\PeopleImages;
use App\Support\PageCache;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Phase 11 change: the stock photos of people stay only in the homepage's
 * German lessons section (and on the sign-in pages, which are settings).
 *
 * On every page and in every language, a photo from the "People · " set is
 * taken out of the hero, text, cards, call-to-action and page heading
 * sections. Images an editor chose from anywhere else in the media library
 * are kept, and the photos themselves stay in the media library.
 */
return new class extends Migration
{
    private const FIELDS = ['image', 'image_secondary'];

    public function up(): void
    {
        $people = DB::table('media_assets')
            ->where('title', 'like', PeopleImages::TITLE_PREFIX.'%')
            ->pluck('id')
            ->all();

        if ($people === []) {
            return;
        }

        foreach (DB::table('pages')->get(['id', 'sections']) as $page) {
            $sections = json_decode((string) $page->sections, true);

            if (! is_array($sections)) {
                continue;
            }

            $changed = false;

            foreach ($sections as $locale => $blocks) {
                if (! is_array($blocks)) {
                    continue;
                }

                foreach ($blocks as $index => $block) {
                    if (($block['type'] ?? null) === 'german_lessons') {
                        continue;
                    }

                    foreach (self::FIELDS as $field) {
                        if (in_array($block['data'][$field] ?? null, $people, true)) {
                            $sections[$locale][$index]['data'][$field] = null;
                            $changed = true;
                        }
                    }
                }
            }

            if ($changed) {
                DB::table('pages')->where('id', $page->id)->update([
                    'sections' => json_encode($sections, JSON_UNESCAPED_UNICODE),
                    'updated_at' => now(),
                ]);
            }
        }

        PageCache::flush();
    }

    public function down(): void
    {
        // Nothing to restore: run `php artisan content:people-images` and pick photos in Admin → Pages if wanted.
    }
};
