<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;

/**
 * A logo upload (Phase 11 addition, Admin → Settings) really is a PNG, WebP
 * or SVG image, judged by its content, not its name. An SVG may not hold
 * anything that runs or loads something: scripts, event handlers
 * (onload=…), javascript: links, embedded HTML or images, entities or
 * links to other files. Logos are served from the public /storage folder,
 * where a hostile SVG opened on its own could otherwise run script on the
 * site's domain.
 */
class SafeLogo implements ValidationRule
{
    /** Patterns an SVG logo may not contain. */
    private const SVG_BLOCKED = [
        '/<\s*script/i',
        '/<\s*foreignObject/i',
        '/<\s*(iframe|embed|object|use|image|feImage|animate|set|handler|listener)\b/i',
        '/\bon[a-z]+\s*=/i',
        '/javascript\s*:/i',
        '/<!\s*ENTITY/i',
        '/<!\s*DOCTYPE[^>]*\[/i',
        '/<\?(?!xml\s)/i',
        // Possessive (?+, *+) so the optional quote cannot be skipped to dodge the #.
        '/\bhref\s*+=\s*+["\']?+\s*+(?!#)/i',
        '/url\s*+\(\s*+["\']?+\s*+(?!#)/i',
        '/@import/i',
    ];

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! $value instanceof UploadedFile || ! self::isSafe($value->getRealPath())) {
            $fail(__('admin.settings.fields.logo_invalid'));
        }
    }

    public static function isSafe(string|false $path): bool
    {
        if ($path === false || ! is_file($path) || ! is_readable($path)) {
            return false;
        }

        $content = (string) file_get_contents($path);

        if (str_starts_with($content, "\x89PNG\r\n\x1a\n")) {
            return true;
        }

        if (str_starts_with($content, 'RIFF') && substr($content, 8, 4) === 'WEBP') {
            return true;
        }

        return self::isSafeSvg($content);
    }

    public static function isSafeSvg(string $content): bool
    {
        // Must be an SVG document: an optional XML declaration, comments and
        // doctype (without an internal subset), then <svg.
        if (! preg_match('/^\s*(<\?xml[^>]*\?>\s*)?((<!--.*?-->|<!DOCTYPE[^>\[]*>)\s*)*<svg[\s>]/is', $content)) {
            return false;
        }

        foreach (self::SVG_BLOCKED as $pattern) {
            if (preg_match($pattern, $content)) {
                return false;
            }
        }

        return true;
    }
}
