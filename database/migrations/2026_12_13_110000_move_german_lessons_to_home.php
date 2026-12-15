<?php

use App\Support\Content\GermanLessonsSection;
use App\Support\PageCache;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Phase 11 addition: the German Lessons page becomes a section of the homepage.
 *
 * - On the homepage, in every language, the text block that linked to the
 *   German Lessons page becomes a "german_lessons" block (chat, illustrated
 *   points, phrase cards, register-interest button). Label, heading and text
 *   that an editor already changed are kept; untouched placeholder copy is
 *   replaced with the section's own text in that language.
 * - Every other link to the old page now opens the contact form with the
 *   German lessons topic.
 * - The German Lessons page is deleted. Its old addresses redirect to
 *   /{locale}#german-lessons (routes/web.php, Navigation::MOVED).
 */
return new class extends Migration
{
    private const LINK_FIELDS = ['link_target', 'button_target', 'primary_target', 'secondary_target'];

    public function up(): void
    {
        foreach (DB::table('pages')->get(['id', 'key', 'sections']) as $page) {
            $sections = json_decode((string) $page->sections, true);

            if (! is_array($sections)) {
                continue;
            }

            $changed = false;

            foreach ($sections as $locale => $blocks) {
                if (! is_array($blocks)) {
                    continue;
                }

                if ($page->key === 'home') {
                    [$blocks, $moved] = $this->moveSection($blocks, (string) $locale);
                    $changed = $changed || $moved;
                }

                [$blocks, $relinked] = $this->relink($blocks);
                $changed = $changed || $relinked;
                $sections[$locale] = $blocks;
            }

            if ($changed) {
                DB::table('pages')->where('id', $page->id)->update([
                    'sections' => json_encode($sections, JSON_UNESCAPED_UNICODE),
                    'updated_at' => now(),
                ]);
            }
        }

        DB::table('pages')->where('key', 'german_lessons')->delete();

        PageCache::flush();
    }

    public function down(): void
    {
        // Not reversible: the page's old content is not kept. Restore a backup if needed.
    }

    /**
     * @param  list<array<string, mixed>>  $blocks
     * @return array{0: list<array<string, mixed>>, 1: bool}
     */
    private function moveSection(array $blocks, string $locale): array
    {
        foreach ($blocks as $block) {
            if (($block['type'] ?? null) === 'german_lessons') {
                return [$blocks, false]; // already moved
            }
        }

        $section = ['type' => 'german_lessons', 'data' => GermanLessonsSection::data($locale)];
        $english = GermanLessonsSection::data('en');

        foreach ($blocks as $index => $block) {
            if (($block['type'] ?? null) !== 'text' || ($block['data']['link_target'] ?? null) !== 'german_lessons') {
                continue;
            }

            // Keep what an editor wrote; replace the English placeholder copied into other languages.
            foreach (['label', 'heading', 'body'] as $field) {
                $old = $block['data'][$field] ?? null;

                if (filled($old) && ($locale === 'en' || $old !== $english[$field])) {
                    $section['data'][$field] = $old;
                }
            }

            $blocks[$index] = $section;

            return [array_values($blocks), true];
        }

        // The editor had removed the old teaser: add the section before "How to join", or at the end.
        $steps = array_search('steps', array_map(fn ($block) => $block['type'] ?? null, $blocks), true);
        array_splice($blocks, $steps === false ? count($blocks) : $steps, 0, [$section]);

        return [array_values($blocks), true];
    }

    /**
     * @param  list<array<string, mixed>>  $blocks
     * @return array{0: list<array<string, mixed>>, 1: bool}
     */
    private function relink(array $blocks): array
    {
        $changed = false;

        foreach ($blocks as $index => $block) {
            foreach (self::LINK_FIELDS as $field) {
                if (($block['data'][$field] ?? null) === 'german_lessons') {
                    $blocks[$index]['data'][$field] = 'contact:german_lessons';
                    $changed = true;
                }
            }
        }

        return [$blocks, $changed];
    }
};
