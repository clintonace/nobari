<?php

/*
|--------------------------------------------------------------------------
| Cookieless analytics (Phase 10)
|--------------------------------------------------------------------------
|
| Plausible or Umami, hosted by them or self-hosted. Off until a provider and
| a script URL are set. Loaded with `defer` on public pages only (never in the
| admin), sets no cookies and needs no consent banner.
|
| Plausible:  ANALYTICS_PROVIDER=plausible
|             ANALYTICS_SCRIPT_URL=https://plausible.io/js/script.js
|             ANALYTICS_SITE_ID=nobari.example          (the data-domain)
|             For Plausible's newer per-site script (…/js/pa-XXXX.js) leave
|             ANALYTICS_SITE_ID empty.
|
| Umami:      ANALYTICS_PROVIDER=umami
|             ANALYTICS_SCRIPT_URL=https://cloud.umami.is/script.js
|             ANALYTICS_SITE_ID=<website id>             (the data-website-id)
|
| ANALYTICS_API_URL: only when events go to another host than the script's
| (Umami's data-host-url, Plausible's data-api). It is added to the CSP.
|
| Custom events sent (resources/js/app.js and the Talent Network form):
| Explore Opportunities, Join, Registration step, Registration submitted,
| Autofill used, Language switch, Theme switch.
|
*/

return [

    'provider' => env('ANALYTICS_PROVIDER'),

    'script_url' => env('ANALYTICS_SCRIPT_URL'),

    'site_id' => env('ANALYTICS_SITE_ID'),

    'api_url' => env('ANALYTICS_API_URL'),

];
