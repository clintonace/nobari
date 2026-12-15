<?php

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;

/*
| Rate limits (Phase 10). The forms keep their own limits on top (contact,
| Talent Network submit, CV autofill, CV scan): see their tests.
*/

/** The Livewire update route (/livewire-…/update). */
function livewireUpdateRoute(): Illuminate\Routing\Route
{
    return collect(Route::getRoutes()->getRoutes())->first(fn ($route) => $route->getName() === 'livewire.update');
}

it('limits Livewire requests and Livewire file uploads', function () {
    expect(livewireUpdateRoute()->gatherMiddleware())->toContain('throttle:livewire')
        ->and(config('livewire.temporary_file_upload.middleware'))->toBe('throttle:uploads');
});

it('answers 429 once a visitor sends too many Livewire requests', function () {
    config(['security.rate_limits.livewire.guest' => 3]);
    $uri = '/'.ltrim(livewireUpdateRoute()->uri(), '/');

    foreach (range(1, 3) as $attempt) {
        expect($this->postJson($uri, [])->status())->not->toBe(429);
    }

    $this->postJson($uri, [])->assertStatus(429);
});

it('counts guests by IP address and staff by account, with more room for staff', function () {
    $guest = Request::create('/', 'POST', server: ['REMOTE_ADDR' => '203.0.113.7']);
    $limits = RateLimiter::limiter('livewire')($guest);

    expect($limits->key)->toBe('ip:203.0.113.7')
        ->and($limits->maxAttempts)->toBe(120);

    $staff = User::factory()->create();
    $signedIn = Request::create('/', 'POST', server: ['REMOTE_ADDR' => '203.0.113.7']);
    $signedIn->setUserResolver(fn () => $staff);

    expect(RateLimiter::limiter('livewire')($signedIn)->key)->toBe('user:'.$staff->id)
        ->and(RateLimiter::limiter('livewire')($signedIn)->maxAttempts)->toBe(600);
});

it('allows a guest few uploads: each one may be a CV for the scanner and AI', function () {
    $limits = RateLimiter::limiter('uploads')(Request::create('/', 'POST', server: ['REMOTE_ADDR' => '203.0.113.7']));

    expect($limits)->toHaveCount(2)
        ->and([$limits[0]->maxAttempts, $limits[0]->decaySeconds])->toBe([10, 60])
        ->and([$limits[1]->maxAttempts, $limits[1]->decaySeconds])->toBe([30, 3600]);
});

it('keeps the limits on the other public endpoints', function (string $name, string $throttle) {
    expect(Route::getRoutes()->getByName($name)?->gatherMiddleware())->toContain($throttle);
})->with([
    'verification link' => ['talent.verify', 'throttle:20,1'],
    'consent link' => ['talent.consent', 'throttle:20,1'],
    'scanned CV pages' => ['talent.cv-scan.page', 'throttle:120,1'],
]);
