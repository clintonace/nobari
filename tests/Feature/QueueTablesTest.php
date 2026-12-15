<?php

use Illuminate\Support\Facades\Schema;

it('has the tables the database queue needs', function (string $table) {
    expect(Schema::hasTable($table))->toBeTrue();
})->with(['jobs', 'job_batches', 'failed_jobs']);

it('uses the database queue driver outside of tests', function () {
    // phpunit.xml forces "sync" for tests, so read the value .env provides.
    $envFile = file_get_contents(base_path('.env.example'));

    expect($envFile)->toContain('QUEUE_CONNECTION=database');
});
