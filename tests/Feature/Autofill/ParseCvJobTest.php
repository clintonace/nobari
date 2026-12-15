<?php

use App\Jobs\ParseCvJob;
use App\Services\Cv\CvParser;
use App\Services\Cv\CvTextExtractor;
use App\Support\Talent\TemporaryCv;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/*
| ParseCvJob (Phase 7): reads the waiting CV and writes what it found to the
| upload's status file. Ollama is faked.
*/

beforeEach(function () {
    Storage::fake('cv_uploads');
});

function waitingCv(string $bytes, string $name = 'ada-cv.pdf'): TemporaryCv
{
    return TemporaryCv::store(UploadedFile::fake()->createWithContent($name, $bytes));
}

it('is a queued job with a 60 second limit and one try', function () {
    $job = new ParseCvJob('token');

    expect($job)->toBeInstanceOf(ShouldQueue::class)
        ->and($job->timeout)->toBe(60)
        ->and($job->tries)->toBe(1)
        ->and($job->failOnTimeout)->toBeTrue();
});

it('writes the fields it found', function () {
    fakeOllama();
    $cv = waitingCv(cvPdf());

    (new ParseCvJob($cv->token))->handle(app(CvTextExtractor::class), app(CvParser::class));

    $status = $cv->status();
    expect($status['stage'])->toBe(TemporaryCv::DONE)
        ->and($status['fields']['name'])->toBe('Ada Lovelace')
        ->and($status['fields']['email'])->toBe('ada.lovelace@example.com')
        ->and($status['fields']['skills'])->toBe(['SQL', 'Power BI', 'Python', 'Excel']);
});

it('refuses a file that is not really a PDF without asking Ollama', function () {
    fakeOllama();
    $cv = waitingCv(docxBytes(), 'ada-cv.pdf');

    ParseCvJob::dispatchSync($cv->token);

    expect($cv->status())->stage->toBe(TemporaryCv::FAILED)->error->toBe('unreadable');
    Http::assertNothingSent();
});

it('stops at a scanned CV without asking Ollama', function () {
    fakeOllama();
    $cv = waitingCv(cvPdf([]));

    ParseCvJob::dispatchSync($cv->token);

    expect($cv->status())->toMatchArray(['stage' => TemporaryCv::FAILED, 'error' => 'no_text']);
    Http::assertNothingSent();
});

it('keeps the contact details when Ollama is down', function () {
    ollamaDown();
    $cv = waitingCv(cvPdf());

    ParseCvJob::dispatchSync($cv->token);

    expect($cv->status())->toMatchArray([
        'stage' => TemporaryCv::FAILED,
        'error' => 'unreachable',
        'contact' => [
            'email' => 'ada.lovelace@example.com',
            'phone' => '+49 151 2345 6789',
            'linkedin_url' => 'https://www.linkedin.com/in/ada-lovelace/',
        ],
    ]);
});

it('fails on an answer that is not JSON', function () {
    fakeOllama('I am sorry, I cannot help with that.');
    $cv = waitingCv(cvPdf());

    ParseCvJob::dispatchSync($cv->token);

    expect($cv->status())->toMatchArray(['stage' => TemporaryCv::FAILED, 'error' => 'invalid']);
});

it('does nothing when the form was submitted in the meantime', function () {
    fakeOllama();
    $cv = waitingCv(cvPdf());
    $cv->delete();

    ParseCvJob::dispatchSync($cv->token);

    Http::assertNothingSent();
    expect(Storage::disk('cv_uploads')->allFiles())->toBe([]);
});

it('tells the form when it crashed or timed out', function () {
    $cv = waitingCv(cvPdf());

    (new ParseCvJob($cv->token))->failed(new RuntimeException('Job timed out'));

    expect($cv->status())->toMatchArray(['stage' => TemporaryCv::FAILED, 'error' => 'crashed']);
});

it('never writes CV content to the log', function () {
    ollamaDown();
    Log::spy();
    $cv = waitingCv(cvPdf());

    ParseCvJob::dispatchSync($cv->token);

    Log::shouldHaveReceived('warning')->once()->withArgs(
        fn (string $message, array $context) => ! str_contains($message.json_encode($context), 'Lovelace') && $context['reason'] === 'unreachable'
    );
});
