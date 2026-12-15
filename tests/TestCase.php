<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Routing\RouteCollection;
use Illuminate\Support\Facades\Route;
use Mcamara\LaravelLocalization\Facades\LaravelLocalization as Localization;
use Mcamara\LaravelLocalization\LaravelLocalization;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Views use @vite; tests must not depend on `npm run build` having run.
        $this->withoutVite();
    }

    protected function tearDown(): void
    {
        putenv(LaravelLocalization::ENV_ROUTE_KEY);

        parent::tearDown();
    }

    /**
     * Register the public routes as a request to /{$locale}/... would.
     *
     * mcamara/laravel-localization picks the route prefix (/en or /de) and the
     * translated slugs while routes load, from the first URL segment. Tests load
     * routes before any request exists, so we set the package's ROUTING_LOCALE
     * and load routes/web.php again on the same application (keeping the
     * RefreshDatabase transaction). Call it before requests in a new language.
     */
    protected function useLocale(string $locale): static
    {
        putenv(LaravelLocalization::ENV_ROUTE_KEY.'='.$locale);

        Localization::setLocale($locale);

        // Drop the public routes registered at boot (or by an earlier useLocale call):
        // Laravel 13 resolves a route name to the FIRST route registered with it.
        // Admin, Livewire and /health routes are kept.
        $router = $this->app['router'];
        $routes = new RouteCollection;

        foreach ($router->getRoutes()->getRoutes() as $route) {
            if (! in_array('locale.preferred', $route->middleware(), true)) {
                $routes->add($route);
            }
        }

        $router->setRoutes($routes);

        Route::middleware('web')->group(base_path('routes/web.php'));

        $routes->refreshNameLookups();
        $routes->refreshActionLookups();

        return $this;
    }
}
