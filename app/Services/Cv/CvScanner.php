<?php

namespace App\Services\Cv;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Sends a PDF CV to the CV scanner (docker/cv-scanner, POST {url}/scan) and
 * checks its answer, so only clean data reaches the form:
 *
 *   pages:    number, width, height, image (PNG bytes, decoded) and blocks
 *   blocks:   id, text, bbox [x0, y0, x1, y1] as fractions 0–1,
 *             kind (heading, text or list), section (or null)
 *   detected: emails, phones, urls, linkedin
 *   method:   text or ocr
 *
 * A block or page that does not fit is dropped; an answer without pages is
 * CvScanFailed::INVALID.
 */
class CvScanner
{
    private const KINDS = ['heading', 'text', 'list'];

    public function available(): bool
    {
        return filled(config('services.cv_scanner.url'));
    }

    /**
     * @return array{
     *     pages: list<array{number: int, width: float, height: float, image: string, blocks: list<array{id: string, text: string, bbox: list<float>, kind: string, section: ?string}>}>,
     *     detected: array{emails: list<string>, phones: list<string>, urls: list<string>, linkedin: ?string},
     *     method: string, page_count: int, took_ms: int
     * }
     *
     * @throws CvScanFailed
     */
    public function scan(string $path): array
    {
        $url = rtrim((string) config('services.cv_scanner.url'), '/');

        if ($url === '') {
            throw new CvScanFailed(CvScanFailed::DISABLED);
        }

        try {
            // The scanner only needs the bytes: the original file name stays here.
            $response = Http::timeout((int) config('services.cv_scanner.timeout'))
                ->connectTimeout(3)
                ->acceptJson()
                ->attach('file', (string) file_get_contents($path), 'cv.pdf', ['Content-Type' => 'application/pdf'])
                ->post($url.'/scan');
        } catch (ConnectionException $exception) {
            throw new CvScanFailed(CvScanFailed::UNREACHABLE, 'CV scanner unreachable: '.Str::limit($exception->getMessage(), 160));
        }

        if ($response->status() === 422) {
            $error = (string) $response->json('error');

            throw new CvScanFailed(
                $error === CvScanFailed::PASSWORD ? CvScanFailed::PASSWORD : CvScanFailed::UNREADABLE,
                'CV scanner refused the file: '.Str::limit($error, 40),
            );
        }

        if (! $response->successful()) {
            throw new CvScanFailed(CvScanFailed::ERROR, 'CV scanner answered HTTP '.$response->status());
        }

        $data = $response->json();

        if (! is_array($data)) {
            throw new CvScanFailed(CvScanFailed::INVALID, 'CV scanner answer is not JSON');
        }

        return $this->clean($data);
    }

    /**
     * @param  array<mixed>  $data
     * @return array<string, mixed>
     */
    private function clean(array $data): array
    {
        $maxBlocks = (int) config('talent.scanner.max_blocks');
        $pages = [];
        $blockCount = 0;

        foreach (array_values((array) ($data['pages'] ?? [])) as $index => $page) {
            if (! is_array($page)) {
                continue;
            }

            $image = base64_decode((string) ($page['image_png_base64'] ?? ''), true);

            if ($image === false || ! str_starts_with($image, "\x89PNG\r\n\x1a\n")) {
                continue;
            }

            $blocks = [];

            foreach ((array) ($page['blocks'] ?? []) as $block) {
                if ($blockCount >= $maxBlocks || ($block = $this->block($block)) === null) {
                    continue;
                }

                $blocks[] = $block;
                $blockCount++;
            }

            $pages[] = [
                'number' => count($pages) + 1,
                'width' => max(1.0, (float) ($page['width'] ?? 595.28)),
                'height' => max(1.0, (float) ($page['height'] ?? 841.89)),
                'image' => $image,
                'blocks' => $blocks,
            ];
        }

        if ($pages === []) {
            throw new CvScanFailed(CvScanFailed::INVALID, 'CV scanner answer has no pages');
        }

        $detected = (array) ($data['detected'] ?? []);

        return [
            'pages' => $pages,
            'detected' => [
                'emails' => $this->strings($detected['emails'] ?? [], 190, fn (string $value) => filter_var($value, FILTER_VALIDATE_EMAIL) !== false),
                'phones' => $this->strings($detected['phones'] ?? [], 40, fn (string $value) => preg_match('/^[+(\d][\d\s().\/-]{5,}$/', $value) === 1),
                'urls' => $this->strings($detected['urls'] ?? [], 255, fn (string $value) => preg_match('#^https?://#i', $value) === 1),
                'linkedin' => $this->strings([$detected['linkedin'] ?? null], 255, fn (string $value) => preg_match('#^https://www\.linkedin\.com/(in|pub)/[^/\s]+$#', $value) === 1)[0] ?? null,
            ],
            'method' => ($data['method'] ?? null) === 'ocr' ? 'ocr' : 'text',
            'page_count' => max(count($pages), (int) ($data['page_count'] ?? 0)),
            'took_ms' => max(0, (int) ($data['took_ms'] ?? 0)),
        ];
    }

    /** @return array{id: string, text: string, bbox: list<float>, kind: string, section: ?string}|null */
    private function block(mixed $block): ?array
    {
        if (! is_array($block) || ! is_string($block['text'] ?? null) || ! is_array($block['bbox'] ?? null) || count($block['bbox']) !== 4) {
            return null;
        }

        $text = trim(Str::limit((string) preg_replace('/[^\P{C}\n]/u', '', $block['text']), (int) config('talent.scanner.max_block_characters'), ''));
        $bbox = array_map(fn (mixed $value) => round(min(1.0, max(0.0, (float) $value)), 4), array_values($block['bbox']));

        if ($text === '' || $bbox[2] <= $bbox[0] || $bbox[3] <= $bbox[1]) {
            return null;
        }

        $id = (string) ($block['id'] ?? '');
        $section = is_string($block['section'] ?? null) ? Str::limit(trim($block['section']), 120, '') : null;

        return [
            'id' => preg_match('/^[a-z0-9-]{1,20}$/', $id) ? $id : 'b'.Str::lower(Str::random(8)),
            'text' => $text,
            'bbox' => $bbox,
            'kind' => in_array($block['kind'] ?? null, self::KINDS, true) ? $block['kind'] : 'text',
            'section' => $section !== '' ? $section : null,
        ];
    }

    /** @return list<string> */
    private function strings(mixed $values, int $max, callable $valid): array
    {
        return collect(is_array($values) ? $values : [])
            ->filter(fn (mixed $value) => is_string($value) && trim($value) !== '' && mb_strlen($value) <= $max)
            ->map(fn (string $value) => trim($value))
            ->filter($valid)
            ->unique()
            ->values()
            ->all();
    }
}
