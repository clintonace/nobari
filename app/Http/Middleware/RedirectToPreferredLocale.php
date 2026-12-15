<?php

namespace App\Http\Middleware;

use App\Support\LocalizedUrls;
use Closure;
use Illuminate\Http\Request;
use Mcamara\LaravelLocalization\Facades\LaravelLocalization;
use Symfony\Component\HttpFoundation\Response;

/**
 * Remember the visitor's language, and send URLs without one to it.
 *
 * - /en/... or /de/...  → serve the page and store the language in the `locale` cookie.
 * - /, /about, ...      → 302 to the same page in the cookie's language,
 *                         or in English when there is no valid cookie.
 *
 * The browser's Accept-Language header is deliberately ignored: the site
 * suggests the browser language (resources/js/app.js) but never forces it.
 *
 * This replaces mcamara's LocaleCookieRedirect, which serves the page at "/"
 * when the cookie holds an unsupported language and builds redirects from the
 * request it was constructed with instead of the current one.
 */
class RedirectToPreferredLocale
{
    public const COOKIE = 'locale';

    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->isMethodSafe()) {
            return $next($request);
        }

        $supported = LocalizedUrls::locales();
        $urlLocale = $request->segment(1);

        if (in_array($urlLocale, $supported, true)) {
            $response = $next($request);
            $response->headers->setCookie(cookie()->forever(self::COOKIE, $urlLocale));

            return $response;
        }

        $remembered = $request->cookie(self::COOKIE);
        $locale = in_array($remembered, $supported, true)
            ? $remembered
            : LaravelLocalization::getDefaultLocale();

        $target = LaravelLocalization::getLocalizedURL($locale, $request->fullUrl(), [], true);

        return redirect()->to($target, 302)->setVary('Cookie', false);
    }
}
