<?php

use App\Models\Skill;
use App\Support\Talent\CvFormMapper;

/*
| CvFormMapper (Phase 7): what the CV says → values the form accepts.
*/

it('maps a whole CV onto the form fields', function () {
    Skill::factory()->approved()->create(['name' => 'Power BI']);

    $parsed = sampleCvReply(['skills' => ['SQL', 'power bi', 'Python'], 'linkedin_url' => 'https://www.linkedin.com/in/ada-lovelace/']);

    expect(CvFormMapper::toForm($parsed))->toBe([
        'name' => 'Ada Lovelace',
        'email' => 'ada.lovelace@example.com',
        'country' => 'DE',
        'city' => 'Berlin',
        'jobTitle' => 'Senior Data Analyst',
        'experience' => 'lead',
        'linkedin' => 'https://www.linkedin.com/in/ada-lovelace/',
        'portfolio' => 'https://ada.dev',
        'phoneCountry' => 'DE',
        'phone' => '15123456789',
        'skills' => ['SQL', 'Power BI', 'Python'],
    ]);
});

it('leaves out what it cannot use', function () {
    expect(CvFormMapper::toForm(['name' => null, 'country' => 'Atlantis', 'phone' => 'call me', 'years_experience' => null, 'skills' => []]))
        ->toBe([]);
});

it('finds the country code for country names in English and German', function (string $written, ?string $code) {
    expect(CvFormMapper::country($written))->toBe($code);
})->with([
    ['Germany', 'DE'],
    ['Deutschland', 'DE'],
    ['germany', 'DE'],
    ['Österreich', 'AT'],
    ['Schweiz', 'CH'],
    ['UK', 'GB'],
    ['England', 'GB'],
    ['United Kingdom', 'GB'],
    ['the Netherlands', 'NL'],
    ['USA', 'US'],
    ['Nigeria', 'NG'],
    ['DE', 'DE'],
    ['Atlantis', null],
    ['', null],
]);

it('splits a phone number into the calling code country and the number', function (string $written, string $region, ?array $expected) {
    expect(CvFormMapper::phone($written, $region))->toBe($expected);
})->with([
    'German, international' => ['+49 151 2345 6789', 'DE', ['DE', '15123456789']],
    'German, 0049' => ['0049 (0)30 1234567', 'DE', ['DE', '301234567']],
    'German, national' => ['0151 23456789', 'DE', ['DE', '15123456789']],
    'British, other country given' => ['+44 20 7946 0958', 'DE', ['GB', '2079460958']],
    'US' => ['+1 (212) 555-0100', 'DE', ['US', '2125550100']],
    'Italian keeps its 0' => ['+39 06 1234 5678', 'IT', ['IT', '0612345678']],
    'Nigerian, national' => ['0803 123 4567', 'NG', ['NG', '8031234567']],
    'not a number' => ['ask me', 'DE', null],
    'too short' => ['+49 12', 'DE', null],
]);

it('turns years of experience into an experience level', function (int|float|null $years, ?string $level) {
    expect(CvFormMapper::experience($years))->toBe($level);
})->with([
    [0, 'entry'], [0.5, 'entry'], [1, 'junior'], [2.5, 'junior'], [3, 'mid'], [4, 'mid'],
    [5, 'senior'], [9, 'senior'], [10, 'lead'], [25, 'lead'], [null, null],
]);

it('takes the city from an address', function (string $written, ?string $city) {
    expect(CvFormMapper::toForm(['city' => $written])['city'] ?? null)->toBe($city);
})->with([
    ['Berlin', 'Berlin'],
    ['10115 Berlin', 'Berlin'],
    ['Berlin, Germany', 'Berlin'],
    ['München 80331', 'München'],
]);

it('uses the approved spelling of known skills and keeps the number of skills within the limit', function () {
    Skill::factory()->approved()->create(['name' => 'JavaScript']);
    config(['talent.skills.max' => 3]);

    expect(CvFormMapper::skills(['javascript', 'SQL', 'Go', 'Rust', 42]))->toBe(['JavaScript', 'SQL', 'Go']);
});
