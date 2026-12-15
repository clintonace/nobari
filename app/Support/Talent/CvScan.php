<?php

namespace App\Support\Talent;

/**
 * A finished scan of an autofill upload (Phase 9), as the copy panel and
 * ParseCvJob use it. Built from TemporaryCv::scanStatus() once ScanCvJob is
 * done; the blocks are in reading order (column by column). Phase 11
 * addition: also from a saved CV's scan (SavedCvScan, any ScannedCv).
 *
 * A block "starts a section" when it is a heading whose text is the section
 * name the scanner gave it ("Experience"); a bold job title is a heading too,
 * but belongs to the section above it.
 */
final class CvScan
{
    /** @param  array{pages: list<array<string, mixed>>, detected?: array<string, mixed>, method?: string}  $result */
    private function __construct(private readonly ScannedCv $cv, private readonly array $result) {}

    public static function for(?ScannedCv $cv): ?self
    {
        $status = $cv?->scanStatus() ?? [];

        if (($status['stage'] ?? null) !== TemporaryCv::DONE || ! is_array($status['result']['pages'] ?? null) || $status['result']['pages'] === []) {
            return null;
        }

        return new self($cv, $status['result']);
    }

    /** text, or ocr when the CV was a scanned image. */
    public function method(): string
    {
        return ($this->result['method'] ?? 'text') === 'ocr' ? 'ocr' : 'text';
    }

    /**
     * Pages with their signed image link, and blocks with the section text a
     * section heading copies.
     *
     * @return list<array{number: int, width: float, height: float, url: string, blocks: list<array<string, mixed>>}>
     */
    public function pages(): array
    {
        $sectionTexts = collect($this->sections())->filter(fn (array $section) => $section['name'] !== null)
            ->mapWithKeys(fn (array $section) => [$section['name'] => $section['text']]);

        return array_map(fn (array $page) => [
            'number' => (int) $page['number'],
            'width' => (float) $page['width'],
            'height' => (float) $page['height'],
            'url' => $this->cv->scanPageUrl((int) $page['number']),
            'blocks' => array_map(fn (array $block) => $block + [
                'starts_section' => self::startsSection($block),
                'section_text' => self::startsSection($block) ? (string) ($sectionTexts[$block['section']] ?? '') : '',
            ], $page['blocks']),
        ], $this->result['pages']);
    }

    /** @return list<array<string, mixed>> every block, in reading order */
    public function blocks(): array
    {
        return array_merge(...array_map(fn (array $page) => $page['blocks'], $this->result['pages']));
    }

    /**
     * The CV by section, in the order the sections first appear. Blocks before
     * the first heading come first, with no name.
     *
     * @return list<array{name: ?string, blocks: list<array<string, mixed>>, text: string}>
     */
    public function sections(): array
    {
        $sections = [];

        foreach ($this->blocks() as $block) {
            $key = $block['section'] ?? '';
            $sections[$key] ??= ['name' => $block['section'] ?? null, 'blocks' => []];

            if (! self::startsSection($block)) {
                $sections[$key]['blocks'][] = $block;
            }
        }

        // Unnamed blocks (name, contact line) first, as they are at the top of a CV.
        if (isset($sections[''])) {
            $sections = ['' => $sections['']] + $sections;
        }

        return array_values(array_map(fn (array $section) => $section + [
            'text' => implode("\n\n", array_column($section['blocks'], 'text')),
        ], array_filter($sections, fn (array $section) => $section['blocks'] !== [] || $section['name'] !== null)));
    }

    /** @return array{email: ?string, phone: ?string, linkedin: ?string} the first of each, for the one-click chips */
    public function detected(): array
    {
        $detected = (array) ($this->result['detected'] ?? []);

        return [
            'email' => $detected['emails'][0] ?? null,
            'phone' => $detected['phones'][0] ?? null,
            'linkedin' => $detected['linkedin'] ?? null,
        ];
    }

    /**
     * The CV as text for Ollama: section by section in reading order, each
     * under a "## Section" line, then contact links that are only clickable
     * in the PDF (a "LinkedIn" label linking to the profile).
     */
    public function sectionText(): string
    {
        $parts = [];

        foreach ($this->sections() as $section) {
            $body = trim($section['text']);

            if ($section['name'] === null) {
                $parts[] = $body;
            } elseif ($body !== '') {
                $parts[] = "## {$section['name']}\n{$body}";
            }
        }

        $text = implode("\n\n", array_filter($parts));
        $detected = (array) ($this->result['detected'] ?? []);
        $links = collect([...($detected['emails'] ?? []), ...($detected['phones'] ?? []), $detected['linkedin'] ?? null, ...($detected['urls'] ?? [])])
            ->filter(fn (mixed $value) => is_string($value) && $value !== '' && ! str_contains($text, $value))
            ->values();

        if ($links->isNotEmpty()) {
            $text .= "\n\n## Links\n".$links->implode("\n");
        }

        return trim($text);
    }

    /** A heading named like the section it is in: it starts that section. */
    public static function startsSection(array $block): bool
    {
        return ($block['kind'] ?? null) === 'heading'
            && is_string($block['section'] ?? null)
            && self::headingName((string) $block['text']) === $block['section'];
    }

    /** As the scanner names sections: spaces collapsed, no trailing colon. */
    private static function headingName(string $text): string
    {
        return (string) preg_replace('/\s+/u', ' ', trim(rtrim(trim($text), ':')));
    }
}
