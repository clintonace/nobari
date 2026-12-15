<?php

namespace App\Providers;

use App\Actions\Fortify\ResetCandidatePassword;
use App\Auth\CandidateUserProvider;
use App\Http\Responses\Account\FailedTwoFactorLoginResponse;
use App\Http\Responses\Account\LoginResponse;
use App\Http\Responses\Account\PasswordResetResponse;
use App\Support\Account\AccountUrls;
use Illuminate\Auth\Middleware\RedirectIfAuthenticated;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\ServiceProvider;
use Laravel\Fortify\Contracts\FailedTwoFactorLoginResponse as FailedTwoFactorLoginResponseContract;
use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;
use Laravel\Fortify\Contracts\PasswordResetResponse as PasswordResetResponseContract;
use Laravel\Fortify\Contracts\TwoFactorLoginResponse as TwoFactorLoginResponseContract;
use Laravel\Fortify\Fortify;

/**
 * Candidate dashboard login (Phase 11), with Laravel Fortify on the
 * "candidate" guard (config/fortify.php).
 *
 * - Fortify's routes are off: the account pages are in the /en and /de route
 *   group with translated slugs (routes/web.php), pointing at Fortify's
 *   controllers for login, the authenticator-app challenge and the reset.
 * - The "candidates" user provider only finds confirmed, not anonymised
 *   candidates (App\Auth\CandidateUserProvider).
 * - After logging in, candidates land on their dashboard in the page's
 *   language; after setting a password, on the login page with a message.
 */
class FortifyServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        Fortify::ignoreRoutes();

        $this->app->singleton(LoginResponseContract::class, LoginResponse::class);
        $this->app->singleton(TwoFactorLoginResponseContract::class, LoginResponse::class);
        $this->app->singleton(FailedTwoFactorLoginResponseContract::class, FailedTwoFactorLoginResponse::class);
        $this->app->bind(PasswordResetResponseContract::class, PasswordResetResponse::class);
    }

    public function boot(): void
    {
        Auth::provider('candidates', fn (Application $app, array $config) => new CandidateUserProvider($app['hash'], $config['model']));

        Fortify::loginView(fn () => view('account.auth.login'));
        Fortify::twoFactorChallengeView(fn () => view('account.auth.two-factor'));
        Fortify::resetPasswordView(fn (Request $request) => view('account.auth.reset-password', ['request' => $request]));

        Fortify::resetUserPasswordsUsing(ResetCandidatePassword::class);

        // A logged-in candidate who opens the login page goes to the dashboard.
        RedirectIfAuthenticated::redirectUsing(fn () => AccountUrls::to('account'));
    }
}
