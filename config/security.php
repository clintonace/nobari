<?php

/*
|--------------------------------------------------------------------------
| Security headers (Phase 10)
|--------------------------------------------------------------------------
|
| Sent on every response by App\Http\Middleware\SecurityHeaders.
|
| csp.enabled      Content-Security-Policy on or off.
| csp.report_only  Send it as Content-Security-Policy-Report-Only: the browser
|                  only reports what it would block (in the console). Useful
|                  for trying a change on the live site first.
| hsts.max_age     Strict-Transport-Security, sent in production only (the
|                  site must be on HTTPS for good once this is live).
| rate_limits      Requests per IP address (guests) or per signed-in user
|                  (staff) to the Livewire endpoints: see AppServiceProvider.
|
*/

return [

    'csp' => [
        'enabled' => (bool) env('CSP_ENABLED', true),
        'report_only' => (bool) env('CSP_REPORT_ONLY', false),
    ],

    'rate_limits' => [
        'livewire' => ['guest' => 120, 'staff' => 600],                         // per minute
        'uploads' => ['guest_per_minute' => 10, 'guest_per_hour' => 30, 'staff' => 120],
    ],

    'hsts' => [
        'max_age' => (int) env('HSTS_MAX_AGE', 31536000),
        'include_subdomains' => (bool) env('HSTS_INCLUDE_SUBDOMAINS', true),
    ],

];
