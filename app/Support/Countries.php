<?php

namespace App\Support;

use Locale;
use ResourceBundle;

/**
 * Country names in any language from PHP's intl data (ISO 3166-1 alpha-2 codes).
 */
final class Countries
{
    /** @var array<string, array<string, string>> */
    private static array $cache = [];

    /**
     * Every country, sorted by name: ['DE' => 'Germany', ...].
     *
     * @return array<string, string>
     */
    public static function options(?string $locale = null): array
    {
        $locale ??= app()->getLocale();

        if (isset(self::$cache[$locale])) {
            return self::$cache[$locale];
        }

        $codes = [];
        $bundle = ResourceBundle::create('en', 'ICUDATA-region')?->get('Countries');

        foreach ($bundle ?? [] as $code => $name) {
            // Two letters only: skips continents (001, 150) and placeholder regions (ZZ, EU, QO...).
            if (preg_match('/^[A-Z]{2}$/', (string) $code) && ! in_array($code, ['ZZ', 'EU', 'EZ', 'UN', 'QO', 'XA', 'XB'], true)) {
                $codes[$code] = self::name($code, $locale);
            }
        }

        asort($codes, SORT_LOCALE_STRING);

        return self::$cache[$locale] = $codes;
    }

    public static function name(string $code, ?string $locale = null): string
    {
        $name = Locale::getDisplayRegion('-'.strtoupper($code), $locale ?? app()->getLocale());

        return $name !== '' ? $name : strtoupper($code);
    }

    public static function exists(string $code): bool
    {
        return array_key_exists(strtoupper($code), self::options('en'));
    }
}
