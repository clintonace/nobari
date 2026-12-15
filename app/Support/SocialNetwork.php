<?php

namespace App\Support;

/**
 * Social networks that can be linked from the public footer (Settings).
 * Network names are brand names, so they are not translated.
 */
enum SocialNetwork: string
{
    case LinkedIn = 'linkedin';
    case Xing = 'xing';
    case Instagram = 'instagram';
    case Facebook = 'facebook';
    case X = 'x';
    case YouTube = 'youtube';
    case TikTok = 'tiktok';

    public function label(): string
    {
        return match ($this) {
            self::LinkedIn => 'LinkedIn',
            self::Xing => 'XING',
            self::Instagram => 'Instagram',
            self::Facebook => 'Facebook',
            self::X => 'X',
            self::YouTube => 'YouTube',
            self::TikTok => 'TikTok',
        };
    }

    /** @return array<string, string> value => label, for select fields */
    public static function options(): array
    {
        $options = [];

        foreach (self::cases() as $case) {
            $options[$case->value] = $case->label();
        }

        return $options;
    }
}
