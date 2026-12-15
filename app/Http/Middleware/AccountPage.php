<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Candidate dashboard and its login pages (Phase 11): never indexed, never
 * kept by the browser or a proxy (the back button after logging out must not
 * show someone's profile), and never in the sitemap.
 */
class AccountPage
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        $response->headers->set('Cache-Control', 'no-store, private');

        return $response;
    }
}
