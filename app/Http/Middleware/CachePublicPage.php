<?php

namespace App\Http\Middleware;

use App\Support\PageCache;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

/**
 * Serves guests the cached HTML of public content pages.
 *
 * Runs inside the `web` group, so sessions, cookies (including the language
 * cookie) and CSRF still work on a cache hit: only the page body is cached.
 *
 * Phase 10: the page's inline scripts carry the request's CSP nonce
 * (App\Http\Middleware\SecurityHeaders). The cache keeps a placeholder in
 * its place and every hit gets the nonce of the request it answers.
 */
class CachePublicPage
{
    public const NONCE_PLACEHOLDER = '@@csp-nonce@@';

    public function handle(Request $request, Closure $next): Response
    {
        if (! $this->isCacheable($request)) {
            return $next($request);
        }

        $key = PageCache::key($request);
        $cached = PageCache::store()->get($key);

        if (is_array($cached)) {
            return response(str_replace(self::NONCE_PLACEHOLDER, (string) Vite::cspNonce(), $cached['content']), 200, [
                'Content-Type' => $cached['type'],
                'X-Page-Cache' => 'hit',
            ]);
        }

        $response = $next($request);

        if ($this->shouldStore($response)) {
            $nonce = (string) Vite::cspNonce();
            $content = (string) $response->getContent();

            PageCache::store()->put($key, [
                'content' => $nonce !== '' ? str_replace('nonce="'.$nonce.'"', 'nonce="'.self::NONCE_PLACEHOLDER.'"', $content) : $content,
                'type' => $response->headers->get('Content-Type'),
            ], PageCache::ttl());

            $response->headers->set('X-Page-Cache', 'miss');
        }

        return $response;
    }

    private function isCacheable(Request $request): bool
    {
        return PageCache::enabled()
            && $request->isMethod('GET')
            && $request->getQueryString() === null
            && $request->user() === null;
    }

    private function shouldStore(Response $response): bool
    {
        return $response->getStatusCode() === 200
            && $response->getContent() !== false
            && str_starts_with((string) $response->headers->get('Content-Type'), 'text/html')
            && ! str_contains((string) $response->headers->get('Cache-Control'), 'no-store');
    }
}
