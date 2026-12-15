<?php

use Illuminate\Support\Facades\Artisan;

/*
| Production caches (Phase 10): `php artisan site:optimize` caches config,
| the translated routes (one file per language), views, events and Filament.
| Only --clear runs here: caching would freeze this test run's config.
*/

it('is available as site:optimize, with --clear to remove the caches', function () {
    expect(Artisan::all())->toHaveKey('site:optimize');

    $this->artisan('site:optimize', ['--clear' => true])
        ->expectsOutputToContain('optimize:clear')
        ->expectsOutputToContain('route:trans:clear')
        ->expectsOutputToContain('filament:optimize-clear')
        ->assertSuccessful();

    expect(file_exists(app()->getCachedConfigPath()))->toBeFalse()
        ->and(file_exists(app()->getCachedRoutesPath()))->toBeFalse();
});

it('uses the translated route cache, never plain route:cache', function () {
    $command = file_get_contents(app_path('Console/Commands/OptimizeSite.php'));

    expect($command)->toContain("'route:trans:cache'")
        ->and($command)->not->toContain("'route:cache'")
        ->and($command)->not->toContain("'optimize'");
});
