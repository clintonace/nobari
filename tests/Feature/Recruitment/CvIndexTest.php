<?php

use App\Jobs\IndexCvTextJob;
use App\Models\Candidate;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Storage;

beforeEach(fn () => Storage::fake('cvs'));

it('stores the CV text of a PDF', function (string $file, Closure $make) {
    Storage::disk('cvs')->put($file, $make());
    $candidate = Candidate::factory()->create();
    $candidate->forceFill(['cv_path' => $file])->saveQuietly();

    IndexCvTextJob::dispatchSync($candidate->id);

    expect($candidate->refresh()->cv_text)->toContain('Power BI')
        ->and($candidate->cv_indexed_at)->not->toBeNull();
})->with([
    'pdf' => ['cv.pdf', fn () => cvPdf()],
]);

it('leaves the text empty for a scanned or broken CV, and does not try again', function () {
    Storage::disk('cvs')->put('scan.pdf', 'not really a pdf');
    $candidate = Candidate::factory()->create();
    $candidate->forceFill(['cv_path' => 'scan.pdf', 'cv_text' => 'old text'])->saveQuietly();

    IndexCvTextJob::dispatchSync($candidate->id);

    expect($candidate->refresh()->cv_text)->toBeNull()
        ->and($candidate->cv_indexed_at)->not->toBeNull();
});

it('is dispatched when the CV changes, not on other changes', function () {
    Bus::fake([IndexCvTextJob::class]);
    $candidate = Candidate::factory()->withCv('a.pdf')->create();
    Bus::assertDispatchedTimes(IndexCvTextJob::class, 1);

    $candidate->update(['city' => 'Hamburg']);
    Bus::assertDispatchedTimes(IndexCvTextJob::class, 1);

    $candidate->update(['cv_path' => 'b.pdf']);
    Bus::assertDispatchedTimes(IndexCvTextJob::class, 2);
});

it('backfills CVs that were never read', function () {
    Storage::disk('cvs')->put('cv.pdf', cvPdf());
    $old = Candidate::factory()->create();
    $old->forceFill(['cv_path' => 'cv.pdf'])->saveQuietly();
    $done = Candidate::factory()->create();
    $done->forceFill(['cv_path' => 'cv.pdf', 'cv_indexed_at' => now(), 'cv_text' => 'kept'])->saveQuietly();

    $this->artisan('candidates:index-cvs')->expectsOutputToContain('Read 1 CV.')->assertSuccessful();

    expect($old->refresh()->cv_text)->toContain('Power BI')
        ->and($done->refresh()->cv_text)->toBe('kept');

    $this->artisan('candidates:index-cvs', ['--all' => true])->expectsOutputToContain('Read 2 CVs.')->assertSuccessful();
});

it('never shows the CV text in arrays or JSON', function () {
    $candidate = Candidate::factory()->make(['cv_text' => 'secret']);

    expect($candidate->toArray())->not->toHaveKey('cv_text');
});

it('splits a search into terms, keeping short words with their neighbour', function (string $search, array $terms) {
    expect(Candidate::searchWords($search))->toBe($terms);
})->with([
    ['Power BI', ['Power BI']],
    ['SAP FI controlling', ['SAP FI', 'controlling']],
    ['python berlin', ['python', 'berlin']],
    ['"data analyst" Köln', ['data analyst', 'Köln']],
    ['+python -java*', ['python', 'java']],
    ['a', []],
]);
