<?php

use App\Http\Controllers\Account\ApplicationsController;
use App\Http\Controllers\Account\CvDownloadController;
use App\Http\Controllers\Account\DashboardController;
use App\Http\Controllers\Account\InboxController;
use App\Http\Controllers\Account\JobAlertsController;
use App\Http\Controllers\Account\LogoutController;
use App\Http\Controllers\Account\PasswordLinkController;
use App\Http\Controllers\Account\PrivacyController;
use App\Http\Controllers\Account\QuickApplyController;
use App\Http\Controllers\ConsentRenewalController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\CvScanPageController;
use App\Http\Controllers\HealthController;
use App\Http\Controllers\JobAlertUnsubscribeController;
use App\Http\Controllers\JobRoleController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\SavedCvScanPageController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\TalentVerificationController;
use App\Http\Middleware\AccountPage;
use App\Http\Middleware\CachePublicPage;
use App\Http\Middleware\CaptureUtm;
use App\Http\Middleware\NoIndex;
use App\Support\Navigation;
use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Http\Controllers\AuthenticatedSessionController;
use Laravel\Fortify\Http\Controllers\NewPasswordController;
use Laravel\Fortify\Http\Controllers\TwoFactorAuthenticatedSessionController;
use Livewire\Livewire;
use Mcamara\LaravelLocalization\Facades\LaravelLocalization;

/*
|--------------------------------------------------------------------------
| Public site: /en/... and /de/... with translated slugs
|--------------------------------------------------------------------------
|
| Slugs come from lang/{locale}/routes.php (/en/careers, /de/karriere).
| "/" and prefix-less URLs redirect to the visitor's remembered language
| (the `locale` cookie), or to English on a first visit: see
| App\Http\Middleware\RedirectToPreferredLocale.
|
| Phase 11: cache these with `php artisan route:trans:cache`, not route:cache.
|
*/

/*
| Livewire's update endpoint carries the language prefix on public pages
| (/en/livewire-…/update). On every update Livewire looks up the route of the
| page the component lives on (/en/talent-network); the /en and /de routes only
| exist when the request URL starts with the language, so without the prefix
| that lookup fails and Livewire answers 404. Admin pages have no language in
| their URL and keep the plain endpoint.
*/
Route::prefix(LaravelLocalization::setLocale())->group(function () {
    // Phase 10: rate limited per IP (guests) or per user (staff), see AppServiceProvider.
    Livewire::setUpdateRoute(fn (array $handle, string $path) => Route::post($path, $handle)->middleware('throttle:livewire'));
});

Route::group([
    'prefix' => LaravelLocalization::setLocale(),
    'middleware' => ['locale.preferred', 'localize', CaptureUtm::class],
], function () {
    // CMS pages (Phase 3): content from the pages table, full-page cached for guests.
    Route::get('/', PageController::class)
        ->defaults('page', 'home')
        ->middleware(CachePublicPage::class)
        ->name('home');

    foreach (Navigation::translatedPages() as $page) {
        $uri = LaravelLocalization::transRoute("routes.{$page}");

        if (in_array($page, Navigation::CMS, true)) {
            Route::get($uri, PageController::class)
                ->defaults('page', $page)
                ->middleware(CachePublicPage::class)
                ->name($page);
        } else {
            Route::view($uri, "pages.{$page}")->name($page);
        }
    }

    // Phase 11 addition: removed pages redirect to where their content went
    // (German Lessons → the homepage section #german-lessons).
    foreach (Navigation::MOVED as $old => $target) {
        Route::get(LaravelLocalization::transRoute("routes.{$old}"), fn () => redirect()->to(route($target['page']).'#'.$target['anchor'], 301))
            ->name("moved.{$old}");
    }

    Route::post(LaravelLocalization::transRoute('routes.contact'), [ContactController::class, 'store'])
        ->name('contact.send');

    // Careers (Phase 4): the listing above is a Livewire page; each role has its own cached page.
    Route::get(LaravelLocalization::transRoute('routes.role'), JobRoleController::class)
        ->where('slug', '[a-z0-9-]+')
        ->middleware(CachePublicPage::class)
        ->name('role');

    // Talent Network (Phase 5): the form is the "join" page above. After it, and
    // after the email link, these two pages. Never cached or indexed.
    Route::view(LaravelLocalization::transRoute('routes.join_thanks'), 'pages.join-thanks')
        ->middleware(NoIndex::class)
        ->name('join_thanks');

    Route::view(LaravelLocalization::transRoute('routes.join_confirmed'), 'pages.join-confirmed')
        ->middleware(NoIndex::class)
        ->name('join_confirmed');

    // Recruitment (Phase 8): "keep my profile", from the consent reminder email.
    Route::get(LaravelLocalization::transRoute('routes.consent_renew'), [ConsentRenewalController::class, 'show'])
        ->middleware(NoIndex::class)
        ->name('consent_renew');

    Route::post(LaravelLocalization::transRoute('routes.consent_renew'), [ConsentRenewalController::class, 'renew'])
        ->middleware(['throttle:10,1', NoIndex::class])
        ->name('consent_renew.save');

    // Job alerts (Phase 11): "stop job alerts", from the link in the email.
    Route::get(LaravelLocalization::transRoute('routes.job_alerts_off'), [JobAlertUnsubscribeController::class, 'show'])
        ->middleware(NoIndex::class)
        ->name('job_alerts_off');

    Route::post(LaravelLocalization::transRoute('routes.job_alerts_off'), [JobAlertUnsubscribeController::class, 'stop'])
        ->middleware(['throttle:10,1', NoIndex::class])
        ->name('job_alerts_off.save');

    /*
    | Candidate dashboard (Phase 11): /en/account, /de/konto. The "candidate"
    | guard only (never the staff "web" guard); login, the authenticator-app
    | step and the password pages are Laravel Fortify's controllers (see
    | App\Providers\FortifyServiceProvider). Never cached, indexed or in the sitemap.
    */
    Route::middleware(['guest:candidate', AccountPage::class])->group(function () {
        Route::get(LaravelLocalization::transRoute('routes.account_login'), [AuthenticatedSessionController::class, 'create'])
            ->name('login');
        Route::post(LaravelLocalization::transRoute('routes.account_login'), [AuthenticatedSessionController::class, 'store'])
            ->middleware('throttle:20,1')
            ->name('login.store');

        Route::get(LaravelLocalization::transRoute('routes.account_two_factor'), [TwoFactorAuthenticatedSessionController::class, 'create'])
            ->name('two-factor.login');
        Route::post(LaravelLocalization::transRoute('routes.account_two_factor'), [TwoFactorAuthenticatedSessionController::class, 'store'])
            ->middleware('throttle:10,1')
            ->name('two-factor.login.store');

        Route::get(LaravelLocalization::transRoute('routes.account_forgot'), [PasswordLinkController::class, 'show'])
            ->name('password.request');
        Route::post(LaravelLocalization::transRoute('routes.account_forgot'), [PasswordLinkController::class, 'send'])
            ->middleware('throttle:6,1')
            ->name('password.email');

        Route::get(LaravelLocalization::transRoute('routes.account_reset'), [NewPasswordController::class, 'create'])
            ->name('password.reset');
        Route::post(LaravelLocalization::transRoute('routes.account_forgot').'/reset', [NewPasswordController::class, 'store'])
            ->middleware('throttle:10,1')
            ->name('password.update');
    });

    Route::view(LaravelLocalization::transRoute('routes.account_deleted'), 'account.deleted')
        ->middleware(AccountPage::class)
        ->name('account_deleted');

    Route::middleware(['auth:candidate', AccountPage::class])->group(function () {
        Route::get(LaravelLocalization::transRoute('routes.account'), DashboardController::class)
            ->name('account');
        Route::post(LaravelLocalization::transRoute('routes.account_logout'), LogoutController::class)
            ->name('account_logout');

        Route::view(LaravelLocalization::transRoute('routes.account_profile'), 'account.profile')
            ->name('account_profile');
        Route::view(LaravelLocalization::transRoute('routes.account_background'), 'account.background')
            ->name('account_background');

        Route::view(LaravelLocalization::transRoute('routes.account_cv'), 'account.cv')
            ->name('account_cv');
        Route::get(LaravelLocalization::transRoute('routes.account_cv_download'), CvDownloadController::class)
            ->where('version', 'current|[0-9]+')
            ->middleware('throttle:30,1')
            ->name('account_cv_download');

        Route::get(LaravelLocalization::transRoute('routes.account_applications'), ApplicationsController::class)
            ->name('account_applications');

        // Phase 11 addition: copies of the emails sent to the candidate.
        Route::get(LaravelLocalization::transRoute('routes.account_inbox'), [InboxController::class, 'index'])
            ->name('account_inbox');
        Route::get(LaravelLocalization::transRoute('routes.account_inbox_message'), [InboxController::class, 'show'])
            ->where('message', '[0-9]+')
            ->name('account_inbox_message');

        Route::get(LaravelLocalization::transRoute('routes.account_apply'), [QuickApplyController::class, 'show'])
            ->where('slug', '[a-z0-9-]+')
            ->name('account_apply');
        Route::post(LaravelLocalization::transRoute('routes.account_apply'), [QuickApplyController::class, 'store'])
            ->where('slug', '[a-z0-9-]+')
            ->middleware('throttle:10,1')
            ->name('account_apply.store');

        Route::get(LaravelLocalization::transRoute('routes.account_alerts'), [JobAlertsController::class, 'show'])
            ->name('account_alerts');
        Route::put(LaravelLocalization::transRoute('routes.account_alerts'), [JobAlertsController::class, 'update'])
            ->middleware('throttle:10,1')
            ->name('account_alerts.update');

        Route::view(LaravelLocalization::transRoute('routes.account_security'), 'account.security')
            ->name('account_security');

        Route::get(LaravelLocalization::transRoute('routes.account_data'), [PrivacyController::class, 'show'])
            ->name('account_data');
        Route::post(LaravelLocalization::transRoute('routes.account_data_download'), [PrivacyController::class, 'download'])
            ->middleware('throttle:5,1')
            ->name('account_data_download');
        Route::delete(LaravelLocalization::transRoute('routes.account_data'), [PrivacyController::class, 'destroy'])
            ->middleware('throttle:5,1')
            ->name('account_delete');
    });
});

/*
|--------------------------------------------------------------------------
| Not localised
|--------------------------------------------------------------------------
*/

Route::get('/health', HealthController::class)->name('health');

// SEO (Phase 10): a sitemap per language, their index, and robots.txt.
Route::get('/sitemap.xml', [SitemapController::class, 'index'])->name('sitemap');
Route::get('/sitemap-{locale}.xml', [SitemapController::class, 'locale'])
    ->where('locale', '[a-z]{2}')
    ->name('sitemap.locale');
Route::get('/robots.txt', [SitemapController::class, 'robots'])->name('robots');

// The link in the "confirm your email" message (Phase 5). Outside the language
// routes so queued emails can build it; it redirects to the page in the
// candidate's language.
Route::get('/talent/verify/{candidate}', TalentVerificationController::class)
    ->middleware(['throttle:20,1', NoIndex::class])
    ->name('talent.verify');

// A scanned CV page for the copy panel in the Talent Network form (Phase 9).
// Signed with a relative signature, so it works behind any host name.
Route::get('/talent/cv-scan/{token}/{page}', CvScanPageController::class)
    ->where(['token' => '[A-Za-z0-9]{40}', 'page' => '[1-9][0-9]?'])
    ->middleware(['signed:relative', 'throttle:120,1', NoIndex::class])
    ->name('talent.cv-scan.page');

// Phase 11 addition: a page of a saved CV's scan, for the copy panel beside
// the education and work experience forms (form steps 4-5 and the dashboard).
Route::get('/talent/cv-scan/saved/{key}/{page}', SavedCvScanPageController::class)
    ->where(['key' => '[A-Za-z0-9]{40}', 'page' => '[1-9][0-9]?'])
    ->middleware(['signed:relative', 'throttle:120,1', NoIndex::class])
    ->name('talent.cv-scan.saved-page');

// The link in the consent reminder email (Phase 8): remembers the consent and
// opens the "keep my profile" page in the candidate's language.
Route::get('/talent/consent/{consent}', [ConsentRenewalController::class, 'open'])
    ->middleware(['throttle:20,1', NoIndex::class])
    ->name('talent.consent');

// The "stop job alerts" link in the job alert email (Phase 11): remembers the
// candidate and opens the page in their language. Changes nothing by itself.
Route::get('/talent/job-alerts/{candidate}', [JobAlertUnsubscribeController::class, 'open'])
    ->middleware(['throttle:20,1', NoIndex::class])
    ->name('talent.job-alerts');
