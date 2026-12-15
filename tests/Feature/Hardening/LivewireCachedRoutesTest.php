<?php

use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;

/*
| With the translated route cache (`site:optimize` in production), Livewire
| must still send public-page updates to the language-prefixed endpoint
| (/en/livewire-…/update). The plain endpoint answers 404 there, which broke
| the Talent Network form steps and its CV upload on the test server.
| See AppServiceProvider::useCachedLivewireUpdateRoute().
*/

/**
 * Handle $path in a fresh app, the way PHP-FPM does for a real visitor: the
 * app picks the cached route file for the language in the request's address
 * while it boots, so the test app (booted without a request) can't be used.
 */
function updateUriWithCachedRoutes(string $path): ?string
{
    $app = require base_path('bootstrap/app.php');
    $response = $app->make(Kernel::class)->handle(Request::create($path));

    expect($response->getStatusCode())->toBe(200);

    preg_match('/data-update-uri="([^"]*)"/', $response->getContent(), $match);

    return $match[1] ?? null;
}

beforeEach(function () {
    Artisan::call('route:trans:cache');
});

afterEach(function () {
    Artisan::call('route:trans:clear');
});

it('keeps the language prefix on the Livewire update endpoint when routes are cached', function (string $page, string $prefix) {
    expect(parse_url(updateUriWithCachedRoutes($page), PHP_URL_PATH))
        ->toStartWith($prefix.'/livewire-')
        ->toEndWith('/update');
})->with([
    'English' => ['/en/talent-network', '/en'],
    'German' => ['/de/talent-netzwerk', '/de'],
]);

it('keeps the plain Livewire update endpoint on admin pages when routes are cached', function () {
    expect(parse_url(updateUriWithCachedRoutes('/admin/login'), PHP_URL_PATH))
        ->toStartWith('/livewire-')
        ->toEndWith('/update');
});
