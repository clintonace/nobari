<?php

use App\Support\Talent\TemporaryCv;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/*
| cv:prune-uploads (Phase 7): CVs uploaded for autofill whose form was never
| submitted are deleted after 24 hours.
*/

beforeEach(function () {
    Storage::fake('cv_uploads');
});

/** A waiting CV uploaded $hours ago. */
function uploadedHoursAgo(int $hours): TemporaryCv
{
    $cv = TemporaryCv::store(UploadedFile::fake()->createWithContent('cv.pdf', cvPdf()));
    $disk = Storage::disk('cv_uploads');

    foreach ($disk->files($cv->token) as $file) {
        touch($disk->path($file), now()->subHours($hours)->getTimestamp());
    }

    return $cv;
}

it('deletes uploads older than 24 hours and keeps newer ones', function () {
    $old = uploadedHoursAgo(25);
    $recent = uploadedHoursAgo(23);
    $new = uploadedHoursAgo(0);

    $this->artisan('cv:prune-uploads')
        ->expectsOutputToContain('Deleted 1 CV upload.')
        ->assertSuccessful();

    Storage::disk('cv_uploads')->assertMissing($old->token);
    expect(TemporaryCv::find($old->token))->toBeNull()
        ->and(TemporaryCv::find($recent->token))->not->toBeNull()
        ->and(TemporaryCv::find($new->token))->not->toBeNull();
});

it('also deletes leftover folders without an upload record', function () {
    $disk = Storage::disk('cv_uploads');
    $disk->put('leftover/status.json', '{"stage":"done"}');
    touch($disk->path('leftover/status.json'), now()->subDays(2)->getTimestamp());
    $disk->makeDirectory('empty');

    $this->artisan('cv:prune-uploads')->assertSuccessful();

    expect($disk->directories())->toBe([]);
});

it('takes another age with --hours', function () {
    $cv = uploadedHoursAgo(3);

    $this->artisan('cv:prune-uploads', ['--hours' => 2])->assertSuccessful();

    expect(TemporaryCv::find($cv->token))->toBeNull();
});

it('says so when there is nothing to delete', function () {
    $this->artisan('cv:prune-uploads')
        ->expectsOutputToContain('No CV uploads to delete.')
        ->assertSuccessful();
});

it('runs every hour', function () {
    $event = collect(app(Schedule::class)->events())
        ->first(fn (Event $event) => str_contains($event->command, 'cv:prune-uploads'));

    expect($event)->not->toBeNull()
        ->and($event->expression)->toBe('0 * * * *')
        ->and($event->withoutOverlapping)->toBeTrue();
});
