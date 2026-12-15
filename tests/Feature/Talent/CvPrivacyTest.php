<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

it('keeps the CV disk private and outside public storage', function () {
    $disk = config('filesystems.disks.cvs');

    expect($disk['driver'])->toBe('local')
        ->and($disk['root'])->toBe(storage_path('app/private/cvs'))
        ->and($disk['visibility'] ?? 'private')->toBe('private')
        ->and($disk['serve'] ?? false)->toBeFalse()
        ->and($disk)->not->toHaveKey('url')
        ->and(str_starts_with($disk['root'], public_path()))->toBeFalse()
        ->and(str_starts_with($disk['root'], storage_path('app/public')))->toBeFalse()
        ->and(config('talent.cv.disk'))->toBe('cvs');
});

it('has no route that serves private files', function () {
    expect(config('filesystems.disks.local.serve'))->toBeFalse()
        ->and(Route::has('storage.local'))->toBeFalse()
        ->and(Route::has('storage.cvs'))->toBeFalse();
});

it('does not serve a stored CV at any guessed /storage address', function () {
    $name = Str::random(40).'.pdf';
    $disk = Storage::disk('cvs');
    $disk->put($name, '%PDF-1.4 test');

    try {
        foreach ([
            "/storage/{$name}",
            "/storage/cvs/{$name}",
            "/storage/private/cvs/{$name}",
            "/storage/app/private/cvs/{$name}",
            "/cvs/{$name}",
        ] as $guess) {
            $this->get($guess)->assertNotFound();
        }

        expect(file_exists(public_path("storage/{$name}")))->toBeFalse()
            ->and(file_exists(public_path("storage/cvs/{$name}")))->toBeFalse();
    } finally {
        $disk->delete($name);
    }
});
