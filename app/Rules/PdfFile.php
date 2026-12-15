<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;

/**
 * The upload really is a PDF: its first bytes are "%PDF" (Phase 9). The
 * extension and the browser's MIME type can be anything a visitor renames
 * a file to; the content cannot.
 */
class PdfFile implements ValidationRule
{
    public const SIGNATURE = '%PDF';

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! $value instanceof UploadedFile || ! self::hasSignature($value->getRealPath())) {
            $fail(__('talent.errors.cv_type', ['size' => (int) config('talent.cv.max_kb') / 1024]));
        }
    }

    public static function hasSignature(string|false $path): bool
    {
        if ($path === false || ! is_file($path) || ! is_readable($path)) {
            return false;
        }

        $handle = fopen($path, 'rb');

        if ($handle === false) {
            return false;
        }

        $start = fread($handle, strlen(self::SIGNATURE));
        fclose($handle);

        return $start === self::SIGNATURE;
    }
}
