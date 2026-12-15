<?php

/*
| Careers (Phase 4).
|
| timezone: deadlines are dates; a role stays open until the end of its
|           deadline day in this timezone, then `roles:close-expired` closes it.
| currencies: offered for the optional salary range.
| share_image: Open Graph image for roles without their own (1200 × 630, in public/).
*/

return [
    'timezone' => env('CAREERS_TIMEZONE', 'Europe/Berlin'),

    'currencies' => ['EUR', 'GBP', 'USD', 'CHF'],

    'share_image' => 'images/og/careers.png',
];
