<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\Support\Providers\RouteServiceProvider;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Livewire\Mechanisms\HandleRequests\HandleRequests;
use Mcamara\LaravelLocalization\Traits\LoadsTranslatedCachedRoutes;

class AppServiceProvider extends ServiceProvider
{
    use LoadsTranslatedCachedRoutes;

    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Phase 10: `php artisan route:trans:cache` writes one route file per
        // language (the slugs differ); load the one for this request's language.
        // Plain `route:cache` / `optimize` would 404 the localised pages: use
        // `php artisan site:optimize` in production.
        RouteServiceProvider::loadCachedRoutesUsing(function () {
            $this->loadCachedRoutes();
            $this->useCachedLivewireUpdateRoute();
        });

        $this->configureRateLimits();
    }

    /**
     * Livewire boots before the cached routes load, finds no update route and
     * registers its own default one at /livewire-…/update. With cached routes
     * routes/web.php never runs, so its setUpdateRoute() call (the /en or /de
     * prefixed endpoint) never replaces that default, and every Livewire
     * request on a public page (form steps, CV upload) answers 404.
     * Once the cached routes have loaded, point Livewire at the cached
     * `livewire.update` route: /en/… or /de/… on public pages, the plain
     * endpoint on admin pages.
     */
    private function useCachedLivewireUpdateRoute(): void
    {
        // Registered after loadCachedRoutes(), so it runs after the cached
        // route file has been required.
        $this->app->booted(function () {
            $route = collect(Route::getRoutes()->getRoutes())
                ->first(fn ($route) => $route->getName() === 'livewire.update');

            if ($route) {
                app(HandleRequests::class)->setUpdateRoute(fn () => $route);
            }
        });
    }

    /**
     * Phase 10: request limits for the Livewire endpoints (config/security.php).
     * The forms add their own on top: contact (5 per 10 minutes), Talent Network
     * submit, CV autofill and CV scan (config/talent.php).
     *
     * - livewire: every Livewire request (form steps, live validation, careers
     *   filters, the admin). Per signed-in user, otherwise per IP address.
     * - uploads: Livewire file uploads (the CV and its autofill upload, admin
     *   media). Guests get few: each one is a CV for the scanner and Ollama.
     */
    private function configureRateLimits(): void
    {
        RateLimiter::for('livewire', function (Request $request) {
            $limit = config('security.rate_limits.livewire');

            return $request->user()
                ? Limit::perMinute($limit['staff'])->by('user:'.$request->user()->getAuthIdentifier())
                : Limit::perMinute($limit['guest'])->by('ip:'.$request->ip());
        });

        RateLimiter::for('uploads', function (Request $request) {
            $limit = config('security.rate_limits.uploads');

            return $request->user()
                ? Limit::perMinute($limit['staff'])->by('user:'.$request->user()->getAuthIdentifier())
                : [
                    Limit::perMinute($limit['guest_per_minute'])->by('minute:'.$request->ip()),
                    Limit::perHour($limit['guest_per_hour'])->by('hour:'.$request->ip()),
                ];
        });
    }
}
