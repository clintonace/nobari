<?php

namespace App\Support;

/**
 * Cookieless analytics settings (config/analytics.php, Phase 10).
 */
final class Analytics
{
    public const PROVIDERS = ['plausible', 'umami'];

    public static function enabled(): bool
    {
        return in_array(self::provider(), self::PROVIDERS, true)
            && self::origin(self::scriptUrl()) !== null;
    }

    public static function provider(): ?string
    {
        $provider = strtolower(trim((string) config('analytics.provider')));

        return $provider !== '' ? $provider : null;
    }

    public static function scriptUrl(): string
    {
        return trim((string) config('analytics.script_url'));
    }

    public static function siteId(): ?string
    {
        $id = trim((string) config('analytics.site_id'));

        return $id !== '' ? $id : null;
    }

    public static function apiUrl(): ?string
    {
        $url = trim((string) config('analytics.api_url'));

        return self::origin($url) !== null ? $url : null;
    }

    /**
     * Hosts the browser loads the script from and sends events to, for the
     * Content-Security-Policy. Empty when analytics is off.
     *
     * @return list<string>
     */
    public static function origins(): array
    {
        if (! self::enabled()) {
            return [];
        }

        return array_values(array_unique(array_filter([
            self::origin(self::scriptUrl()),
            self::origin((string) self::apiUrl()),
        ])));
    }

    /** https://host[:port] of an absolute http(s) URL, or null. */
    public static function origin(string $url): ?string
    {
        $parts = parse_url($url);

        if (! is_array($parts) || ! in_array($parts['scheme'] ?? null, ['http', 'https'], true) || empty($parts['host'])) {
            return null;
        }

        return $parts['scheme'].'://'.$parts['host'].(isset($parts['port']) ? ':'.$parts['port'] : '');
    }
}
