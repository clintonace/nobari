<?php

use Illuminate\Support\Facades\DB;

it('reports ok when the database is reachable', function () {
    $this->getJson('/health')
        ->assertOk()
        ->assertExactJson([
            'status' => 'ok',
            'db' => true,
        ])
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow');
});

it('reports the database as down without leaking connection details', function () {
    // Point the default connection at a closed port so the query fails fast.
    config([
        'database.connections.broken' => array_merge(
            config('database.connections.mysql'),
            ['host' => '127.0.0.1', 'port' => 1],
        ),
        'database.default' => 'broken',
    ]);
    DB::purge('broken');

    try {
        $this->getJson('/health')
            ->assertStatus(503)
            ->assertExactJson([
                'status' => 'error',
                'db' => false,
            ]);
    } finally {
        // Restore it so RefreshDatabase can roll back its transaction.
        config(['database.default' => 'mysql']);
    }
});

it('is not cached by browsers or proxies', function () {
    $cacheControl = $this->get('/health')->headers->get('Cache-Control');

    expect($cacheControl)->toContain('no-store');
});
