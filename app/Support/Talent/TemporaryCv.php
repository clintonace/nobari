<?php

namespace App\Support\Talent;

use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Throwable;

/**
 * A CV uploaded for autofill, waiting for the form to be submitted.
 *
 * It lives on the private `cv_uploads` disk in a folder named after a random
 * 40-character token:
 *   {token}/cv.pdf        the file (PDF only, Phase 9)
 *   {token}/upload.json   original name, type, size, upload time
 *   {token}/status.json   what ParseCvJob has done so far (stage, fields, error)
 *   {token}/scan.json     what ScanCvJob has done (Phase 9: stage, error, result)
 *   {token}/pages/{n}.png the scanned pages, served by a signed route
 *
 * Submit moves the file to the `cvs` disk (moveTo) and deletes the folder.
 * Folders left behind are deleted after 24 hours (prune(), scheduled hourly).
 */
final class TemporaryCv implements ScannedCv // ScannedCv: Phase 11 addition
{
    /** Stages written by ParseCvJob, in order; done and failed are final. */
    public const QUEUED = 'queued';

    public const READING = 'reading';

    public const ANALYSING = 'analysing';

    public const DONE = 'done';

    public const FAILED = 'failed';

    /** ScanCvJob's stage while the scanner works (then done or failed). */
    public const SCANNING = 'scanning';

    /** @param  array{original_name: string, mime: string, size: int, extension: string, uploaded_at: int}  $meta */
    private function __construct(public readonly string $token, private readonly array $meta) {}

    public static function store(UploadedFile $file): self
    {
        $token = Str::random(40);
        $extension = 'pdf';
        $meta = [
            'original_name' => Str::limit(basename((string) $file->getClientOriginalName()), 180, ''),
            'mime' => (string) $file->getMimeType(),
            'size' => (int) $file->getSize(),
            'extension' => $extension,
            'uploaded_at' => now()->getTimestamp(),
        ];

        $disk = self::disk();
        $disk->putFileAs($token, $file, "cv.{$extension}");
        $disk->put("{$token}/upload.json", json_encode($meta, JSON_THROW_ON_ERROR));

        $cv = new self($token, $meta);
        $cv->updateStatus(['stage' => self::QUEUED]);

        return $cv;
    }

    /** The upload for $token, or null when the token is malformed or the folder is gone. */
    public static function find(?string $token): ?self
    {
        if ($token === null || ! preg_match('/^[A-Za-z0-9]{40}$/', $token)) {
            return null;
        }

        try {
            $meta = json_decode((string) self::disk()->get("{$token}/upload.json"), true);
        } catch (Throwable) {
            return null;
        }

        if (! is_array($meta) || ($meta['extension'] ?? null) !== 'pdf' || ! self::disk()->exists("{$token}/cv.{$meta['extension']}")) {
            return null;
        }

        return new self($token, $meta);
    }

    public static function disk(): Filesystem
    {
        return Storage::disk(config('talent.autofill.disk'));
    }

    public function path(): string
    {
        return "{$this->token}/cv.{$this->extension()}";
    }

    /** Full path on this server, for the PDF reader. */
    public function localPath(): string
    {
        return self::disk()->path($this->path());
    }

    public function extension(): string
    {
        return $this->meta['extension'];
    }

    public function originalName(): string
    {
        return $this->meta['original_name'];
    }

    public function mime(): string
    {
        return $this->meta['mime'];
    }

    public function size(): int
    {
        return (int) $this->meta['size'];
    }

    /** Unix time of the upload. */
    public function uploadedAt(): int
    {
        return (int) ($this->meta['uploaded_at'] ?? 0);
    }

    /** When the folder is deleted by prune() (and the page image links stop working). */
    public function expiresAt(): int
    {
        return $this->uploadedAt() + (int) config('talent.autofill.keep_hours') * 3600;
    }

    /**
     * What ParseCvJob has done so far. While the job writes the file a read can
     * see half of it: that counts as "no news yet" (queued).
     *
     * @return array{stage: string, fields?: array<string, mixed>, contact?: array<string, ?string>, error?: string}
     */
    public function status(): array
    {
        try {
            $status = json_decode((string) self::disk()->get("{$this->token}/status.json"), true);
        } catch (Throwable) {
            $status = null;
        }

        return is_array($status) && is_string($status['stage'] ?? null) ? $status : ['stage' => self::QUEUED];
    }

    /** @param  array<string, mixed>  $changes  merged into the current status */
    public function updateStatus(array $changes): void
    {
        $status = array_merge($this->status(), $changes, ['updated_at' => now()->getTimestamp()]);

        self::disk()->put("{$this->token}/status.json", json_encode($status, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE));
    }

    /**
     * What ScanCvJob has done: [] before it started, then stage scanning, done
     * (with result: pages without images, detected, method) or failed (error).
     *
     * @return array{stage?: string, error?: string, result?: array<string, mixed>}
     */
    public function scanStatus(): array
    {
        try {
            $status = json_decode((string) self::disk()->get("{$this->token}/scan.json"), true);
        } catch (Throwable) {
            return [];
        }

        return is_array($status) && is_string($status['stage'] ?? null) ? $status : [];
    }

    /** @param  array<string, mixed>  $status  replaces the scan status */
    public function updateScan(array $status): void
    {
        self::disk()->put("{$this->token}/scan.json", json_encode($status + ['updated_at' => now()->getTimestamp()], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE));
    }

    /** Deletes the scan (to scan again); the CV stays. */
    public function forgetScan(): void
    {
        self::disk()->delete("{$this->token}/scan.json");
        self::disk()->deleteDirectory("{$this->token}/pages");
    }

    public function scanPagePath(int $number): string
    {
        return "{$this->token}/pages/{$number}.png";
    }

    public function storeScanPage(int $number, string $png): void
    {
        self::disk()->put($this->scanPagePath($number), $png);
    }

    /**
     * A signed link to a scanned page image. Relative, so it works behind any
     * host name; it ends when the folder is deleted, and stays the same on
     * every render, so the browser keeps the image cached.
     */
    public function scanPageUrl(int $number): string
    {
        return URL::temporarySignedRoute(
            'talent.cv-scan.page',
            Carbon::createFromTimestamp($this->expiresAt()),
            ['token' => $this->token, 'page' => $number],
            absolute: false,
        );
    }

    /** Moves the CV to its permanent place and deletes the temporary folder. */
    public function moveTo(string $disk, string $path): void
    {
        $stream = self::disk()->readStream($this->path());

        try {
            Storage::disk($disk)->writeStream($path, $stream);
        } finally {
            if (is_resource($stream)) {
                fclose($stream);
            }
        }

        $this->delete();
    }

    public function delete(): void
    {
        self::disk()->deleteDirectory($this->token);
    }

    /** Deletes uploads older than $hours (submitted ones are already gone). Returns how many. */
    public static function prune(int $hours): int
    {
        $disk = self::disk();
        $cutoff = now()->subHours($hours)->getTimestamp();
        $deleted = 0;

        foreach ($disk->directories() as $folder) {
            $files = $disk->files($folder);
            $marker = in_array("{$folder}/upload.json", $files, true) ? "{$folder}/upload.json" : ($files[0] ?? null);

            if ($marker === null || $disk->lastModified($marker) < $cutoff) {
                $disk->deleteDirectory($folder);
                $deleted++;
            }
        }

        return $deleted;
    }
}
