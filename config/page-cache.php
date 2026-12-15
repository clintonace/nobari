<?php

/*
|--------------------------------------------------------------------------
| Full-page cache for public CMS pages
|--------------------------------------------------------------------------
|
| Guests get the rendered HTML of content pages straight from this cache.
| It is cleared automatically when a page, FAQ, media item or the site
| settings are saved, and when the front-end assets are rebuilt.
| Clear it by hand with: php artisan page-cache:clear
|
| Never cached: signed-in users, requests with a query string, and pages
| that send "Cache-Control: no-store" (the contact form).
|
*/

return [

    'enabled' => (bool) env('PAGE_CACHE_ENABLED', true),

    // A store of its own, so clearing pages never clears sessions or rate limits.
    'store' => env('PAGE_CACHE_STORE', 'pages'),

    // Seconds. Shortened automatically when a page is scheduled to publish sooner.
    'ttl' => (int) env('PAGE_CACHE_TTL', 60 * 60 * 24 * 7),

];
