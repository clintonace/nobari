<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Remembers campaign parameters (utm_source, utm_medium, utm_campaign,
 * utm_term, utm_content) for the visit, so a registration made a few pages
 * later can still say where the visitor came from (Candidate::$source).
 *
 * Only runs when the URL carries UTM parameters; those URLs have a query
 * string and are never served from the page cache. The latest campaign wins.
 */
class CaptureUtm
{
    public const KEYS = ['utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content'];

    public const SESSION_KEY = 'talent.utm';

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->isMethod('GET') && ($utm = self::fromQuery($request->query())) !== []) {
            $request->session()->put(self::SESSION_KEY, $utm + [
                'landing_page' => '/'.ltrim($request->path(), '/'),
                'captured_at' => now()->toIso8601String(),
            ]);
        }

        return $next($request);
    }

    /**
     * The UTM parameters in a query, cleaned: strings only, 100 characters each.
     *
     * @param  array<string, mixed>  $query
     * @return array<string, string>
     */
    public static function fromQuery(array $query): array
    {
        $utm = [];

        foreach (self::KEYS as $key) {
            $value = $query[$key] ?? null;

            if (is_string($value) && ($value = trim(strip_tags($value))) !== '') {
                $utm[$key] = mb_substr($value, 0, 100);
            }
        }

        return $utm;
    }
}
