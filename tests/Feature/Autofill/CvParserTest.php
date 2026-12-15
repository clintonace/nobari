<?php

use App\Services\Cv\CvParseFailed;
use App\Services\Cv\CvParser;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

/*
| CvParser (Phase 7): the request to Ollama, and the checks on its answer.
| Ollama is faked (fakeOllama() / ollamaDown() in tests/Pest.php).
*/

function sampleCvText(): string
{
    return implode("\n", sampleCvLines());
}

function expectParseFailure(string $reason): void
{
    expect(fn () => app(CvParser::class)->parse(sampleCvText()))
        ->toThrow(fn (CvParseFailed $exception) => expect($exception->reason)->toBe($reason));
}

it('asks Ollama for exactly the agreed keys, as JSON, without streaming', function () {
    fakeOllama();

    app(CvParser::class)->parse(sampleCvText());

    Http::assertSentCount(1);
    Http::assertSent(function (Request $request) {
        $system = $request['messages'][0]['content'];

        foreach (CvParser::FIELDS as $key) {
            expect($system)->toContain("\"{$key}\"");
        }

        return $request->url() === 'http://ollama.test/api/chat'
            && $request->method() === 'POST'
            && $request['model'] === 'qwen2.5:3b'
            && $request['stream'] === false
            && $request['format'] === 'json'
            && $request['options']['temperature'] === 0
            && $request['options']['num_ctx'] === 8192
            && $request['messages'][0]['role'] === 'system'
            && str_contains($system, 'Use null for anything not found')
            && $request['messages'][1]['role'] === 'user'
            && str_contains($request['messages'][1]['content'], 'ada.lovelace@example.com');
    });
});

it('returns every field from the answer', function () {
    fakeOllama();

    expect(app(CvParser::class)->parse(sampleCvText()))->toBe([
        'name' => 'Ada Lovelace',
        'email' => 'ada.lovelace@example.com',
        'phone' => '+49 151 2345 6789',
        'country' => 'Germany',
        'city' => 'Berlin',
        'job_title' => 'Senior Data Analyst',
        'years_experience' => 10,
        'skills' => ['SQL', 'Power BI', 'Python', 'Excel'],
        'education' => ['MSc Mathematics, University of London, 2014'],
        'languages' => ['English (native)', 'German (C1)'],
        'linkedin_url' => 'https://www.linkedin.com/in/ada-lovelace/',
        'portfolio_url' => 'https://ada.dev',
    ]);
});

it('turns nulls and missing keys into null or an empty list', function () {
    fakeOllama(['name' => 'Ada Lovelace', 'email' => null, 'skills' => null]);

    $result = app(CvParser::class)->parse("Ada Lovelace\nNo contact details here.");

    expect($result)->toHaveKeys(CvParser::FIELDS)
        ->and($result['name'])->toBe('Ada Lovelace')
        ->and($result['email'])->toBeNull()
        ->and($result['phone'])->toBeNull()
        ->and($result['years_experience'])->toBeNull()
        ->and($result['skills'])->toBe([])
        ->and($result['education'])->toBe([])
        ->and($result['linkedin_url'])->toBeNull();
});

it('replaces contact details that are not in the CV with the ones that are', function () {
    fakeOllama(sampleCvReply([
        'email' => 'someone.else@example.org',
        'phone' => '+1 555 0100 999',
        'linkedin_url' => 'https://linkedin.com/in/somebody',
        'portfolio_url' => 'https://made-up.example',
    ]));

    $result = app(CvParser::class)->parse(sampleCvText());

    expect($result['email'])->toBe('ada.lovelace@example.com')
        ->and($result['phone'])->toBe('+49 151 2345 6789')
        ->and($result['linkedin_url'])->toBe('https://www.linkedin.com/in/ada-lovelace/')
        ->and($result['portfolio_url'])->toBeNull();
});

it('accepts a phone number the model wrote with a country code the CV leaves out', function () {
    fakeOllama(sampleCvReply(['phone' => '+49 151 23456789']));

    $result = app(CvParser::class)->parse("Ada Lovelace\nMobil: 0151 23456789\nBerlin");

    expect($result['phone'])->toBe('+49 151 23456789');
});

it('drops single bad values and keeps the rest', function () {
    fakeOllama(sampleCvReply([
        'name' => 'Ada Lovelace 1815',
        'city' => ['Berlin'],
        'job_title' => 'n/a',
        'years_experience' => 'a lot',
        'skills' => 'SQL, Python',
        'languages' => ['German', 42, 'German'],
    ]));

    $result = app(CvParser::class)->parse(sampleCvText());

    expect($result['name'])->toBeNull()
        ->and($result['city'])->toBeNull()
        ->and($result['job_title'])->toBeNull()
        ->and($result['years_experience'])->toBeNull()
        ->and($result['skills'])->toBe([])
        ->and($result['languages'])->toBe(['German', '42'])
        ->and($result['email'])->toBe('ada.lovelace@example.com');
});

it('reads "12 years" and writes names in capitals as a name', function () {
    fakeOllama(sampleCvReply(['years_experience' => '12 years', 'name' => 'ADA LOVELACE']));

    $result = app(CvParser::class)->parse(sampleCvText());

    expect($result['years_experience'])->toBe(12.0)->and($result['name'])->toBe('Ada Lovelace');
});

it('accepts JSON wrapped in a code fence', function () {
    fakeOllama("```json\n".json_encode(sampleCvReply())."\n```");

    expect(app(CvParser::class)->parse(sampleCvText())['name'])->toBe('Ada Lovelace');
});

it('fails on an answer that is not JSON', function () {
    fakeOllama('Sure! Here are the details: Ada Lovelace, Berlin.');

    expectParseFailure(CvParseFailed::INVALID);
});

it('fails on JSON that is not the expected object', function (string $content) {
    fakeOllama($content);

    expectParseFailure(CvParseFailed::INVALID);
})->with([
    'a list' => ['["Ada Lovelace", "Berlin"]'],
    'other keys' => ['{"candidate": "Ada Lovelace"}'],
    'empty' => ['   '],
    'cut off' => ['{"name": "Ada Lovelace", "email": "ada'],
]);

it('fails when Ollama answers with an error', function (int $status) {
    fakeOllama(['error' => 'model "qwen2.5:3b" not found'], $status);

    expectParseFailure(CvParseFailed::ERROR);
})->with([404, 500, 503]);

it('fails when Ollama cannot be reached or times out', function () {
    ollamaDown();

    expectParseFailure(CvParseFailed::UNREACHABLE);
});

it('does nothing without an Ollama address', function () {
    config(['services.ollama.url' => null]);
    Http::preventStrayRequests();
    Http::fake();

    expectParseFailure(CvParseFailed::DISABLED);
    Http::assertNothingSent();
});

it('sends at most the configured number of characters', function () {
    config(['talent.autofill.max_characters' => 100]);
    fakeOllama();

    app(CvParser::class)->parse(sampleCvText().str_repeat("\nMore experience", 500));

    Http::assertSent(fn (Request $request) => mb_strlen($request['messages'][1]['content']) < 200);
});

it('finds email, phone and LinkedIn in the text without the model', function () {
    expect(CvParser::contactDetails(sampleCvText()))->toBe([
        'email' => 'ada.lovelace@example.com',
        'phone' => '+49 151 2345 6789',
        'linkedin_url' => 'https://www.linkedin.com/in/ada-lovelace/',
    ]);
});

it('finds a labelled national phone number but not dates or postcodes', function () {
    expect(CvParser::contactDetails("Ada\n10115 Berlin\n01.2019 - 12.2021 Analyst\nTelefon: 030 1234 5678")['phone'])->toBe('030 1234 5678')
        ->and(CvParser::contactDetails("Ada\n10115 Berlin\n01.2019 - 12.2021 Analyst\n2000 - 2004 School")['phone'])->toBeNull();
});
