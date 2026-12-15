<?php

use App\Filament\AvatarProviders\InitialsAvatarProvider;
use App\Http\Middleware\CachePublicPage;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Testing\TestResponse;

/*
| Security headers (Phase 10): App\Http\Middleware\SecurityHeaders.
*/

/** The CSP directives of a response: ['script-src' => [...], ...]. @return array<string, list<string>> */
function cspOf(TestResponse $response, string $header = 'Content-Security-Policy'): array
{
    return collect(explode(';', (string) $response->headers->get($header)))
        ->map(fn (string $part) => preg_split('/\s+/', trim($part)))
        ->filter(fn (array $part) => $part[0] !== '')
        ->mapWithKeys(fn (array $part) => [$part[0] => array_slice($part, 1)])
        ->all();
}

it('sends the security headers on public pages, the admin and errors', function (string $path) {
    $response = $this->useLocale('en')->get($path);

    expect($response->headers->get('X-Frame-Options'))->toBe('SAMEORIGIN')
        ->and($response->headers->get('X-Content-Type-Options'))->toBe('nosniff')
        ->and($response->headers->get('Referrer-Policy'))->toBe('strict-origin-when-cross-origin')
        ->and($response->headers->get('Permissions-Policy'))->toContain('camera=()')
        ->and($response->headers->get('Cross-Origin-Opener-Policy'))->toBe('same-origin')
        ->and($response->headers->get('Content-Security-Policy'))->toContain("default-src 'self'")
        ->and($response->headers->has('Strict-Transport-Security'))->toBeFalse();
})->with(['/en', '/en/careers', '/en/talent-network', '/admin/login', '/en/no-such-page', '/sitemap.xml']);

it('allows only own scripts, nonced inline scripts, Turnstile and nothing to frame the site', function () {
    $response = $this->useLocale('en')->get('/en')->assertOk();
    $csp = cspOf($response);
    preg_match("/'nonce-([^']+)'/", implode(' ', $csp['script-src']), $nonce);

    expect($csp['script-src'])->toContain("'self'", 'https://challenges.cloudflare.com')
        ->and($csp['script-src'])->not->toContain("'unsafe-inline'")
        ->and($csp['script-src'])->not->toContain("'unsafe-eval'")
        ->and($csp['frame-src'])->toBe(['https://challenges.cloudflare.com'])
        ->and($csp['frame-ancestors'])->toBe(["'self'"])
        ->and($csp['object-src'])->toBe(["'none'"])
        ->and($csp['form-action'])->toBe(["'self'"])
        ->and($csp['base-uri'])->toBe(["'self'"])
        ->and($nonce[1] ?? '')->not->toBe('');

    // Every inline script on the page carries this response's nonce.
    preg_match_all('#<script(?![^>]*\bsrc=)(?![^>]*application/(?:ld\+)?json)[^>]*>#', $response->getContent(), $inline);

    expect($inline[0])->not->toBeEmpty();

    foreach ($inline[0] as $tag) {
        expect($tag)->toContain('nonce="'.$nonce[1].'"');
    }
});

it('allows eval only on pages that load Livewire (Alpine needs it)', function (string $path, bool $eval) {
    $csp = cspOf($this->useLocale('en')->get($path));

    expect(in_array("'unsafe-eval'", $csp['script-src'], true))->toBe($eval);
})->with([
    'content page' => ['/en/about', false],
    'careers listing' => ['/en/careers', true],
    'Talent Network form' => ['/en/talent-network', true],
    'admin login' => ['/admin/login', true],
]);

it('gives a cached page the nonce of the request it answers', function () {
    config(['page-cache.enabled' => true]);

    $first = $this->useLocale('en')->get('/en/about')->assertHeader('X-Page-Cache', 'miss');
    $second = $this->useLocale('en')->get('/en/about')->assertHeader('X-Page-Cache', 'hit');

    $nonce = fn ($response) => preg_match("/'nonce-([^']+)'/", (string) $response->headers->get('Content-Security-Policy'), $m) ? $m[1] : null;

    expect($nonce($first))->not->toBe($nonce($second))
        ->and($second->getContent())->toContain('nonce="'.$nonce($second).'"')
        ->and($second->getContent())->not->toContain('nonce="'.$nonce($first).'"')
        ->and($second->getContent())->not->toContain(CachePublicPage::NONCE_PLACEHOLDER);
});

it('adds the analytics host when analytics is set up', function () {
    config([
        'analytics.provider' => 'umami',
        'analytics.script_url' => 'https://stats.nobari.example/script.js',
        'analytics.site_id' => 'abc-123',
        'analytics.api_url' => 'https://collect.nobari.example',
    ]);

    $csp = cspOf($this->useLocale('en')->get('/en/about'));

    expect($csp['script-src'])->toContain('https://stats.nobari.example')
        ->and($csp['connect-src'])->toContain('https://stats.nobari.example', 'https://collect.nobari.example');
});

it('sends HSTS and upgrades insecure requests in production only', function () {
    app()->detectEnvironment(fn () => 'production');

    $response = $this->useLocale('en')->get('/en/about');

    expect($response->headers->get('Strict-Transport-Security'))->toBe('max-age=31536000; includeSubDomains')
        ->and($response->headers->get('Content-Security-Policy'))->toContain('upgrade-insecure-requests');
});

it('can send the policy as report-only, or not at all', function () {
    config(['security.csp.report_only' => true]);
    $response = $this->useLocale('en')->get('/en/about');

    expect($response->headers->has('Content-Security-Policy'))->toBeFalse()
        ->and(cspOf($response, 'Content-Security-Policy-Report-Only'))->toHaveKey('script-src');

    config(['security.csp.enabled' => false]);
    $response = $this->useLocale('en')->get('/en/about');

    expect($response->headers->has('Content-Security-Policy'))->toBeFalse()
        ->and($response->headers->has('Content-Security-Policy-Report-Only'))->toBeFalse()
        ->and($response->headers->get('X-Frame-Options'))->toBe('SAMEORIGIN');
});

it('keeps the headers for signed-in staff', function () {
    $this->actingAs(User::factory()->create());

    expect($this->useLocale('en')->get('/en/about')->headers->get('X-Frame-Options'))->toBe('SAMEORIGIN');
});

it('draws staff avatars locally instead of asking ui-avatars.com', function () {
    $user = User::factory()->create(['name' => 'Grace Brewster Hopper']);
    $url = (new InitialsAvatarProvider)->get($user);

    expect(Filament::getPanel('admin')->getDefaultAvatarProvider())->toBe(InitialsAvatarProvider::class)
        ->and($url)->toStartWith('data:image/svg+xml;base64,')
        ->and(base64_decode(substr($url, strlen('data:image/svg+xml;base64,'))))->toContain('>GB</text>');
});
