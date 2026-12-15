<?php

namespace App\Support;

use Illuminate\Http\Request;
use Mcamara\LaravelLocalization\Facades\LaravelLocalization;

/**
 * URLs of the current page in every supported language.
 *
 * Used for the EN | DE switch, hreflang and canonical tags. The current URL is
 * always passed in explicitly: the localisation package keeps the request it
 * was built with, which is stale inside tests and queued work.
 */
final class LocalizedUrls
{
    public function __construct(private readonly Request $request) {}

    /**
     * The current page in $locale, keeping the query string
     * (so a filtered Careers view stays filtered after switching).
     */
    public function switchTo(string $locale): string
    {
        if ($url = $this->parameterisedUrl($locale)) {
            $query = $this->request->getQueryString();

            return $query === null ? $url : $url.'?'.$query;
        }

        return LaravelLocalization::getLocalizedURL($locale, $this->request->fullUrl(), [], true);
    }

    /**
     * The current page in $locale without a query string: for canonical and hreflang.
     */
    public function canonical(?string $locale = null): string
    {
        if ($url = $this->parameterisedUrl($locale ?? app()->getLocale())) {
            return $url;
        }

        return LaravelLocalization::getLocalizedURL(
            $locale ?? app()->getLocale(),
            $this->request->url(),
            [],
            true,
        );
    }

    /**
     * hreflang alternates: ['en' => url, 'de' => url].
     *
     * @return array<string, string>
     */
    public function alternates(): array
    {
        $urls = [];

        foreach (self::locales() as $locale) {
            $urls[$locale] = $this->canonical($locale);
        }

        return $urls;
    }

    /**
     * Translated routes with parameters (e.g. routes.role = careers/{slug}): the
     * localisation package keeps the slug of the current language for those, so
     * build them from lang/{locale}/routes.php with the current route's values.
     */
    private function parameterisedUrl(string $locale): ?string
    {
        $route = $this->request->route();
        $name = $route?->getName();

        if (! $name || ! $route->parameters() || ! trans()->has("routes.{$name}", $locale, false)) {
            return null;
        }

        $path = trans("routes.{$name}", [], $locale);

        foreach ($route->parameters() as $key => $value) {
            if (is_scalar($value)) {
                $path = str_replace('{'.$key.'}', rawurlencode((string) $value), $path);
            }
        }

        return str_contains($path, '{') ? null : url($locale.'/'.$path);
    }

    /**
     * Supported locale codes in display order.
     *
     * @return list<string>
     */
    public static function locales(): array
    {
        return array_keys(LaravelLocalization::getLocalesOrder());
    }

    /**
     * The other languages than the current one.
     *
     * @return list<string>
     */
    public static function otherLocales(): array
    {
        return array_values(array_diff(self::locales(), [app()->getLocale()]));
    }

    /** Open Graph locale, e.g. en_GB, de_DE. */
    public static function regional(string $locale): string
    {
        return LaravelLocalization::getSupportedLocales()[$locale]['regional'] ?? $locale;
    }
}
