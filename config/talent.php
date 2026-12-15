<?php

/*
| Talent Network registration (Phase 5): the 3-step form at /talent-network,
| CV storage, consent wording versions and the email verification link.
*/

return [

    // CVs: PDF only (Phase 9), on the private "cvs" disk (config/filesystems.php).
    // Uploads must also start with %PDF (App\Rules\PdfFile).
    'cv' => [
        'disk' => 'cvs',
        'max_kb' => 5120,
        'extensions' => ['pdf'],
        // Minutes a CV download link from the admin works.
        'link_minutes' => 5,
    ],

    /*
    | Consent. The wording lives in lang/{locale}/talent.php (consent.*).
    | Change `version` whenever that wording changes: every consent row stores
    | the version the candidate agreed to. Months: how long the consent lasts.
    */
    'consent' => [
        'version' => '2026-12-10',
        'application_months' => 6,
        'talent_pool_months' => 24,
    ],

    // The "confirm your email" link stays valid this many days.
    'verification_days' => 7,

    // Skills a candidate can add, and how long one skill name may be.
    'skills' => [
        'max' => 30,
        'max_length' => 50,
    ],

    /*
    | Education and work experience (Phase 11 addition): optional steps 4 and
    | 5 after the form is submitted, and the dashboard's "Education &
    | experience" page. The most entries a candidate can keep of each.
    */
    'background' => [
        'max_educations' => 10,
        'max_experiences' => 15,
        'description_max' => 1000,
        'earliest_year' => 1950,
    ],

    // Spam protection: completed submissions per IP address.
    'rate_limit' => [
        'attempts' => 5,
        'decay_seconds' => 600,
    ],

    // "Resend the email" on the thanks page: one email per cooldown_seconds,
    // and attempts per decay_seconds, per profile and per IP address.
    'resend' => [
        'cooldown_seconds' => 60,
        'attempts' => 3,
        'decay_seconds' => 3600,
    ],

    // Answers kept on the visitor's device (localStorage) for this many days.
    'local_draft_days' => 7,

    /*
    | CV autofill (Phase 7). The connection to Ollama is in config/services.php.
    | - The CV waits in the private "cv_uploads" disk under a random token until
    |   Submit moves it to the "cvs" disk; leftovers are deleted after keep_hours.
    | - The form checks for a result every poll_seconds and gives up after
    |   give_up_seconds (the visitor then carries on by hand).
    | - A PDF with fewer than min_letters letters is treated as a scanned image.
    | - Only the first max_characters of the CV text are sent to the model.
    | - rate_limit: autofill uploads per IP address (the CV is still kept as
    |   their CV above the limit, it is just not read).
    */
    'autofill' => [
        'enabled' => (bool) env('TALENT_AUTOFILL', true),
        'disk' => 'cv_uploads',
        'keep_hours' => 24,
        'poll_seconds' => 2,
        'give_up_seconds' => 30,
        'min_letters' => 100,
        'max_characters' => 8000,
        'rate_limit' => [
            'attempts' => 6,
            'decay_seconds' => 600,
        ],
    ],

    /*
    | CV scanner (Phase 9): "Scan my CV and copy" in the Talent Network form.
    | The connection to the cv-scanner container is in config/services.php.
    | - The scan (its JSON and the page images) is kept in the autofill upload's
    |   folder on the cv_uploads disk and deleted with it (autofill.keep_hours).
    | - The form checks every poll_seconds and gives up after give_up_seconds
    |   (scanned images need OCR, which takes a few seconds a page).
    | - rate_limit: scans per IP address.
    | - max_block_characters / max_blocks: limits on what is kept of a scan.
    */
    'scanner' => [
        'enabled' => (bool) env('TALENT_SCANNER', true),
        'poll_seconds' => 2,
        'give_up_seconds' => 60,
        'max_block_characters' => 4000,
        'max_blocks' => 400,
        'rate_limit' => [
            'attempts' => 10,
            'decay_seconds' => 600,
        ],
        /*
        | Scans of saved CVs (Phase 11 addition), for the copy panel beside the
        | education and work experience forms. Made once per CV file and kept
        | on the private "cv_scans" disk until the CV is deleted.
        | - poll_seconds / give_up_seconds: the page checks this often, and
        |   stops waiting after this long (the queue may be busy).
        | - rescans_per_hour: "Try again" on the dashboard, per candidate.
        */
        'saved' => [
            'disk' => 'cv_scans',
            'poll_seconds' => 3,
            'give_up_seconds' => 180,
            'rescans_per_hour' => 3,
        ],
    ],

    /*
    | Recruitment management (Phase 8).
    | - search_characters: how much of a CV's text is kept for the search.
    | - board_limit: cards shown per column on the recruitment board (the
    |   newest status changes first; the applications list has them all).
    | - reminder_days: the "your consent ends soon" email goes out this many
    |   days before the Talent Network consent ends.
    | - renew_link_days: how long the link in that email works.
    */
    'recruitment' => [
        'search_characters' => 100000,
        'board_limit' => 50,
        'reminder_days' => 30,
        'renew_link_days' => 45,
    ],

];
