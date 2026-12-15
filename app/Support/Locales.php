<?php

namespace App\Support;

use Mcamara\LaravelLocalization\Facades\LaravelLocalization;

/**
 * Site languages for CMS content. English is the source language; every
 * other language is a translation of it.
 */
final class Locales
{
    /**
     * @return list<string>
     */
    public static function all(): array
    {
        return array_keys(LaravelLocalization::getSupportedLocales());
    }

    public static function source(): string
    {
        return config('app.fallback_locale', 'en');
    }

    /**
     * @return list<string>
     */
    public static function translations(): array
    {
        return array_values(array_diff(self::all(), [self::source()]));
    }

    /** Native name for tabs and badges: "English", "Deutsch". */
    public static function name(string $locale): string
    {
        return LaravelLocalization::getSupportedLocales()[$locale]['native'] ?? strtoupper($locale);
    }
}
