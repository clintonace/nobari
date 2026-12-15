<?php

namespace App\Providers\Filament;

use App\Filament\AvatarProviders\InitialsAvatarProvider;
use App\Http\Controllers\Admin\CandidateCvController;
use App\Http\Middleware\NoIndex;
use App\Settings\SiteSettings;
use BezhanSalleh\FilamentShield\FilamentShieldPlugin;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\Auth\Pages\Login;
use Filament\Auth\Pages\PasswordReset\RequestPasswordReset;
use Filament\Auth\Pages\PasswordReset\ResetPassword;
use Filament\Enums\ThemeMode;
use Filament\FontProviders\LocalFontProvider;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;

/**
 * NOBARI admin dashboard at /admin.
 *
 * - Access: users with super_admin, content_editor or recruiter (App\Models\User::canAccessPanel).
 * - Two-factor authentication (authenticator app) is REQUIRED: until a user has
 *   set it up, every admin page redirects to the set-up screen.
 * - Roles and permissions: spatie/laravel-permission + Filament Shield.
 * - Every response carries X-Robots-Tag: noindex.
 * - Look: "glass dashboard" theme (resources/css/filament/admin/theme.css), dark by
 *   default, with the slim icon rail on the left as the only menu: it opens on hover.
 */
class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login()
            ->passwordReset()
            ->profile(isSimple: false)
            ->multiFactorAuthentication(
                [
                    AppAuthentication::make()
                        ->brandName('NOBARI')
                        ->recoverable()
                        ->regenerableRecoveryCodes(),
                ],
                isRequired: true,
            )
            ->brandName('NOBARI Admin')
            // Phase 11 addition: the logo uploaded in Settings, else the name as text.
            // Closures, so the settings are read per request, not at boot.
            ->brandLogo(fn (): ?string => app(SiteSettings::class)->logoUrl())
            ->darkModeBrandLogo(fn (): ?string => app(SiteSettings::class)->logoDarkUrl())
            ->brandLogoHeight('2rem')
            ->colors([
                // Matches --accent in resources/css/theme.css (light theme).
                'primary' => Color::hex('#0e7c66'),
                'gray' => Color::Slate,
            ])
            // Self-hosted Inter shipped with Filament: no font CDN.
            ->font('Inter', provider: LocalFontProvider::class)
            // Phase 10: initials drawn locally, not fetched from ui-avatars.com (CSP, privacy).
            ->defaultAvatarProvider(InitialsAvatarProvider::class)
            ->viteTheme('resources/css/filament/admin/theme.css')
            ->defaultThemeMode(ThemeMode::Dark)
            ->sidebarWidth('16rem')
            ->collapsedSidebarWidth('4.5rem')
            ->navigationGroups([
                NavigationGroup::make(fn (): string => __('admin.navigation.content')),
                NavigationGroup::make(fn (): string => __('admin.navigation.recruitment')),
                NavigationGroup::make(fn (): string => __('admin.navigation.system')),
            ])
            // Livewire's automatic asset injection is off site-wide (config/livewire.php),
            // so public content pages ship no framework JS. The admin adds them here.
            ->renderHook(PanelsRenderHook::HEAD_END, fn (): string => Blade::render('@livewireStyles'))
            // The full menu, shown as a slim icon rail that opens on hover (sidebar-peek view + theme.css).
            ->renderHook(PanelsRenderHook::BODY_END, fn (): string => view('filament.admin.sidebar-peek')->render())
            ->renderHook(PanelsRenderHook::BODY_END, fn (): string => Blade::render('@livewireScripts'))
            // Phase 11 addition: the photo chosen in Settings → "Sign-in page photos", beside the
            // sign-in and password reset forms (partials/auth-visual, resources/css/people.css).
            ->renderHook(
                PanelsRenderHook::SIMPLE_LAYOUT_START,
                fn (): string => view('partials.auth-visual', ['asset' => app(SiteSettings::class)->authImage('admin')])->render(),
                scopes: [Login::class, RequestPasswordReset::class, ResetPassword::class],
            )
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->plugins([
                FilamentShieldPlugin::make(),
            ])
            ->middleware([
                NoIndex::class,
                DisableBladeIconComponents::class,
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                AuthenticateSession::class,
                SubstituteBindings::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ])
            // CV downloads (Phase 6): behind the panel's login and two-factor
            // checks, plus a signed, short-lived link. See CandidateCvController.
            ->authenticatedRoutes(function () {
                Route::get('candidates/{candidate}/cv', CandidateCvController::class)
                    ->middleware('signed')
                    ->name('candidates.cv');
            });
    }
}
