<?php

use Database\Seeders\ContentSeeder;

// Phase 1: "/" now redirects to the visitor's language (see Public/LanguagePreferenceTest.php).
it('redirects the root URL to the English home page', function () {
    $this->get('/')->assertRedirect(url('/en'));
});

it('returns a successful response for the English home page', function () {
    // Phase 3: the homepage content comes from the CMS.
    $this->seed(ContentSeeder::class);

    $this->useLocale('en')->get('/en')->assertOk();
});
