<?php

/*
| Translated URL slugs: /en/{slug}. Keys match the route names.
| Changing a slug changes a public URL: Phase 3 adds 301s for old slugs.
*/

return [
    'about' => 'about',
    'what_we_do' => 'what-we-do',
    'why_nobari' => 'why-nobari',
    'german_lessons' => 'german-lessons',
    'careers' => 'careers',
    'role' => 'careers/{slug}',
    'join' => 'talent-network',
    'join_thanks' => 'talent-network/thank-you',
    'join_confirmed' => 'talent-network/confirmed',
    'consent_renew' => 'talent-network/keep-my-profile',
    'faqs' => 'faqs',
    'contact' => 'contact',
    'imprint' => 'imprint',
    'privacy' => 'privacy',
    'terms' => 'terms',

    // Candidate dashboard (Phase 11). Never cached, indexed or in the sitemap.
    'account' => 'account',
    'account_login' => 'account/login',
    'account_two_factor' => 'account/two-factor',
    'account_forgot' => 'account/password',
    'account_reset' => 'account/password/{token}',
    'account_logout' => 'account/logout',
    'account_profile' => 'account/profile',
    'account_background' => 'account/background',
    'account_cv' => 'account/cv',
    'account_cv_download' => 'account/cv/{version}',
    'account_applications' => 'account/applications',
    'account_inbox' => 'account/inbox',
    'account_inbox_message' => 'account/inbox/{message}',
    'account_apply' => 'account/apply/{slug}',
    'account_alerts' => 'account/job-alerts',
    'account_security' => 'account/security',
    'account_data' => 'account/my-data',
    'account_data_download' => 'account/my-data/download',
    'account_deleted' => 'account/deleted',
    'job_alerts_off' => 'talent-network/stop-job-alerts',
];
