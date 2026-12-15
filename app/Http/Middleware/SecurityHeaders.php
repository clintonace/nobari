<?php

namespace App\Http\Middleware;

use App\Services\Turnstile;
use App\Support\Analytics;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Livewire\Mechanisms\FrontendAssets\FrontendAssets;
use Symfony\Component\HttpFoundation\Response;

/**
 * Security headers on every response (Phase 10). See config/security.php.
 *
 * Content-Security-Policy:
 * - Scripts: this site's own files, inline scripts that carry this request's
 *   nonce (Vite, Livewire and Filament add it themselves; the few inline
 *   scripts in our views print Vite::cspNonce()), Cloudflare Turnstile and
 *   the analytics host. Pages that load Livewire (the forms, the careers
 *   filters, the admin) also allow 'unsafe-eval': Alpine evaluates its
 *   attributes (x-data, wire:click …) with new Function().
 * - Styles: own files plus inline style attributes (position boxes, Livewire
 *   and Filament styles).
 * - Frames: Turnstile only. Nobody may frame this site but itself.
 * - Forms post to this site only.
 *
 * Cached pages (App\Http\Middleware\CachePublicPage) store a placeholder in
 * place of the nonce and get this request's nonce back when served.
 *
 * Also: X-Frame-Options, X-Content-Type-Options, Referrer-Policy,
 * Permissions-Policy, Cross-Origin-Opener-Policy, and HSTS in production.
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        Vite::useCspNonce();

        $response = $next($request);

        $headers = $response->headers;

        if (config('security.csp.enabled')) {
            $header = config('security.csp.report_only') ? 'Content-Security-Policy-Report-Only' : 'Content-Security-Policy';
            $headers->set($header, $this->policy($request, (string) Vite::cspNonce()));
        }

        $headers->set('X-Frame-Options', 'SAMEORIGIN');
        $headers->set('X-Content-Type-Options', 'nosniff');
        $headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=(), usb=(), interest-cohort=()');
        $headers->set('Cross-Origin-Opener-Policy', 'same-origin');

        if (app()->isProduction()) {
            $headers->set('Strict-Transport-Security', 'max-age='.(int) config('security.hsts.max_age')
                .(config('security.hsts.include_subdomains') ? '; includeSubDomains' : ''));
        }

        return $response;
    }

    public function policy(Request $request, string $nonce): string
    {
        $turnstile = Analytics::origin(Turnstile::SCRIPT_URL);
        $analytics = Analytics::origins();
        [$hot, $hotSocket] = $this->viteDevServer();

        $scripts = ["'self'", "'nonce-{$nonce}'", $turnstile, ...$analytics, $hot];

        if ($this->needsEval($request)) {
            $scripts[] = "'unsafe-eval'";
        }

        $directives = [
            'default-src' => ["'self'"],
            'script-src' => $scripts,
            'style-src' => ["'self'", "'unsafe-inline'", $hot],
            'img-src' => ["'self'", 'data:', 'blob:'],
            'font-src' => ["'self'", 'data:', $hot],
            'connect-src' => ["'self'", ...$analytics, $turnstile, $hot, $hotSocket],
            'frame-src' => [$turnstile],
            'worker-src' => ["'self'", 'blob:'],
            'manifest-src' => ["'self'"],
            'media-src' => ["'self'"],
            'object-src' => ["'none'"],
            'base-uri' => ["'self'"],
            'form-action' => ["'self'"],
            'frame-ancestors' => ["'self'"],
        ];

        $parts = [];

        foreach ($directives as $name => $sources) {
            $parts[] = $name.' '.implode(' ', array_values(array_unique(array_filter($sources))));
        }

        if (app()->isProduction()) {
            $parts[] = 'upgrade-insecure-requests';
        }

        return implode('; ', $parts);
    }

    /** Livewire rendered its scripts on this page, or the admin panel. */
    private function needsEval(Request $request): bool
    {
        return app(FrontendAssets::class)->hasRenderedScripts
            || $request->is('admin', 'admin/*');
    }

    /**
     * The Vite dev server (`npm run dev`) and its websocket, so hot reload
     * works while developing. Nothing once the assets are built.
     *
     * @return array{0: ?string, 1: ?string}
     */
    private function viteDevServer(): array
    {
        if (! Vite::isRunningHot()) {
            return [null, null];
        }

        $origin = Analytics::origin(trim((string) @file_get_contents(public_path('hot'))));

        return [$origin, $origin ? preg_replace('#^http#', 'ws', $origin) : null];
    }
}
