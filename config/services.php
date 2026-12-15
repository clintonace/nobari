<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Resend, Postmark, AWS, and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    // Cloudflare Turnstile bot check on public forms (Phase 3). With no keys
    // set the check is skipped, so set both in production.
    'turnstile' => [
        'site_key' => env('TURNSTILE_SITE_KEY'),
        'secret_key' => env('TURNSTILE_SECRET_KEY'),
    ],

    /*
    | Ollama, for CV autofill (Phase 7): POST {url}/api/chat. With no URL the
    | autofill drop zone is not shown and the form works as before.
    | - timeout: seconds to wait for an answer (the job itself stops at 60).
    | - connect_timeout: give up quickly when the server cannot be reached.
    | - context: tokens the model may read (Ollama's default is too small for a CV).
    | - keep_alive: how long Ollama keeps the model loaded after a request
    |   ("30m", "24h", or -1 to keep it loaded; loading takes about 20 s).
    */
    'ollama' => [
        'url' => env('OLLAMA_URL'),
        'model' => env('OLLAMA_MODEL', 'qwen2.5:3b'),
        'timeout' => (int) env('OLLAMA_TIMEOUT', 45),
        'connect_timeout' => (int) env('OLLAMA_CONNECT_TIMEOUT', 5),
        'context' => (int) env('OLLAMA_CONTEXT', 8192),
        'keep_alive' => is_numeric($keepAlive = env('OLLAMA_KEEP_ALIVE', '30m')) ? (int) $keepAlive : $keepAlive,
    ],

    /*
    | CV scanner (Phase 9): the cv-scanner container, POST {url}/scan with a
    | PDF. It returns the CV as page images and text blocks for the copy
    | panel. With no URL the "Scan my CV" option is not offered.
    | - timeout: seconds to wait for a scan (scanned CVs need OCR, which is slow).
    */
    'cv_scanner' => [
        'url' => env('CV_SCANNER_URL'),
        'timeout' => (int) env('CV_SCANNER_TIMEOUT', 30),
    ],

    // Virus scanning of CV uploads (Phase 10): the clamav container's clamd.
    // CLAMAV_REQUIRED=true refuses uploads while ClamAV cannot be reached.
    'clamav' => [
        'host' => env('CLAMAV_HOST'),
        'port' => (int) env('CLAMAV_PORT', 3310),
        'timeout' => (int) env('CLAMAV_TIMEOUT', 30),
        'connect_timeout' => 3,
        'required' => (bool) env('CLAMAV_REQUIRED', false),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

];
