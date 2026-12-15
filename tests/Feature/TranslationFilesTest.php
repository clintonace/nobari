<?php

use Illuminate\Support\Arr;

/*
| Every string the site shows lives in lang/en and lang/de.
| This test fails when a key exists in one language but not the other.
*/

function translationFiles(string $locale): array
{
    return collect(glob(lang_path("{$locale}/*.php")))
        ->mapWithKeys(fn (string $path) => [basename($path, '.php') => require $path])
        ->all();
}

it('has the same translation files in English and German', function () {
    expect(array_keys(translationFiles('de')))->toEqualCanonicalizing(array_keys(translationFiles('en')));
});

it('has the same keys in English and German', function () {
    $en = array_keys(Arr::dot(translationFiles('en')));
    $de = array_keys(Arr::dot(translationFiles('de')));

    expect(array_values(array_diff($en, $de)))->toBe([], 'Missing in lang/de')
        ->and(array_values(array_diff($de, $en)))->toBe([], 'Missing in lang/en');
});

it('has no empty translations', function (string $locale) {
    $empty = array_keys(array_filter(Arr::dot(translationFiles($locale)), fn ($value) => $value === ''));

    expect($empty)->toBe([]);
})->with('locales');

it('has a unique slug for every page within a language', function (string $locale) {
    $slugs = require lang_path("{$locale}/routes.php");

    expect(array_unique($slugs))->toHaveCount(count($slugs));
})->with('locales');
