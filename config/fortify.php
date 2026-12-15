<?php

use Laravel\Fortify\Features;

/*
|--------------------------------------------------------------------------
| Laravel Fortify: candidate dashboard login (Phase 11)
|--------------------------------------------------------------------------
|
| Fortify runs the candidate login, the authenticator-app challenge and the
| password reset, on the "candidate" guard only. Staff keep logging in to
| /admin through Filament on the "web" guard.
|
| Fortify's own routes are switched off (App\Providers\FortifyServiceProvider):
| the account pages live under /en/account and /de/konto with translated
| slugs, registered in routes/web.php. There is no open registration: a
| candidate joins through the Talent Network form and claims the account by
| setting a password from the confirmation email.
|
*/

return [

    'guard' => 'candidate',

    'middleware' => ['web'],

    'auth_middleware' => 'auth',

    'passwords' => 'candidates',

    'username' => 'email',

    'email' => 'email',

    // Candidate emails are stored in lower case.
    'lowercase_usernames' => true,

    'views' => true,

    // Unused: responses go to the dashboard in the page's language (App\Http\Responses\Account).
    'home' => '/',

    'prefix' => '',

    'domain' => null,

    // null: Fortify's own login throttle (5 tries a minute per email and IP).
    'limiters' => [
        'login' => null,
        'passkeys' => null,
    ],

    'redirects' => [
        'login' => null,
        'logout' => null,
        'password-confirmation' => null,
        'register' => null,
        'email-verification' => null,
        'password-reset' => null,
    ],

    'features' => [
        Features::resetPasswords(),
        Features::twoFactorAuthentication([
            'confirm' => true,
            'confirmPassword' => true,
        ]),
    ],

];
