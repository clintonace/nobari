<?php

use App\Jobs\ScanCvJob;
use App\Services\Cv\CvScanner;
use App\Support\Talent\TemporaryCv;
use Illuminate\Support\Facades\Storage;

/*
| The signed route for scanned CV pages (Phase 9). The CV is personal data:
| the link only works with its signature and until the upload is deleted.
*/

beforeEach(function () {
    Storage::fake('cv_uploads');
    fakeScanner();
    $this->cv = TemporaryCv::store(pdfUpload('ada-cv.pdf'));
    (new ScanCvJob($this->cv->token))->handle(app(CvScanner::class));
});

it('shows a scanned page with its signed link', function () {
    $response = $this->get($this->cv->scanPageUrl(1));

    $response->assertOk()
        ->assertHeader('Content-Type', 'image/png')
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
        ->assertHeader('X-Content-Type-Options', 'nosniff');
    expect($response->headers->get('Cache-Control'))->toContain('private')
        ->and($response->getContent())->toBe(tinyPng());
});

it('gives the same link on every render, so the browser can cache the image', function () {
    expect($this->cv->scanPageUrl(1))->toBe($this->cv->scanPageUrl(1))
        ->and($this->cv->scanPageUrl(1))->toStartWith("/talent/cv-scan/{$this->cv->token}/1?expires=");
});

it('refuses a link without a valid signature', function (Closure $url) {
    $this->get($url($this->cv))->assertForbidden();
})->with([
    'no signature' => [fn (TemporaryCv $cv) => "/talent/cv-scan/{$cv->token}/1"],
    'another page' => [fn (TemporaryCv $cv) => str_replace("/{$cv->token}/1?", "/{$cv->token}/2?", $cv->scanPageUrl(1))],
    'another upload' => [fn (TemporaryCv $cv) => str_replace($cv->token, str_repeat('a', 40), $cv->scanPageUrl(1))],
]);

it('stops working when the upload is deleted after 24 hours', function () {
    $url = $this->cv->scanPageUrl(1);

    $this->travel(25)->hours();

    $this->get($url)->assertForbidden();
});

it('is not found for a page that was not scanned, or a submitted CV', function () {
    $this->get($this->cv->scanPageUrl(2))->assertNotFound();

    $url = $this->cv->scanPageUrl(1);
    $this->cv->delete();

    $this->get($url)->assertNotFound();
});
