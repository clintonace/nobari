<?php

namespace App\Support;

/**
 * Icons editors can pick for CMS cards. Each name has an inline SVG in
 * resources/views/components/line-icon.blade.php.
 */
final class Icons
{
    public const OPTIONS = [
        'database',
        'chart',
        'layers',
        'workflow',
        'users',
        'globe',
        'book',
        'message',
        'target',
        'sprout',
        'shield',
    ];

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return collect(self::OPTIONS)
            ->mapWithKeys(fn (string $icon) => [$icon => __("admin.icons.{$icon}")])
            ->all();
    }
}
