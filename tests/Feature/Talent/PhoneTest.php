<?php

use App\Support\Phone;

it('formats phone numbers as E.164', function (string $number, string $region, ?string $expected) {
    expect(Phone::normalize($number, $region))->toBe($expected);
})->with([
    'German mobile' => ['0151 23456789', 'DE', '+4915123456789'],
    'with + and (0)' => ['+49 (0)151 2345-6789', 'DE', '+4915123456789'],
    '00 prefix, other region' => ['0049 151 23456789', 'GB', '+4915123456789'],
    'UK landline' => ['020 7946 0958', 'GB', '+442079460958'],
    'French mobile' => ['06 12 34 56 78', 'FR', '+33612345678'],
    'Italy keeps its 0' => ['02 1234 5678', 'IT', '+390212345678'],
    'US with brackets' => ['(555) 123-4567', 'US', '+15551234567'],
    'Nigerian mobile' => ['0803 123 4567', 'NG', '+2348031234567'],
    'letters' => ['0151 CALL ME', 'DE', null],
    'too short' => ['123', 'DE', null],
    'too long' => ['+49 1512 3456 7890 1234', 'DE', null],
    'empty' => ['', 'DE', null],
    'unknown region' => ['0151 23456789', 'XX', null],
]);

it('lists calling codes by country name', function () {
    $options = Phone::options('en');

    expect($options['DE'])->toBe('Germany (+49)')
        ->and(Phone::options('de')['DE'])->toBe('Deutschland (+49)')
        ->and(Phone::callingCode('GB'))->toBe('44');
});
