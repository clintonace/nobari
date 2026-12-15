<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
|--------------------------------------------------------------------------
| Schedule (run by the `scheduler` container: php artisan schedule:work)
|--------------------------------------------------------------------------
*/

// Careers (Phase 4): close roles once their deadline day has ended.
Schedule::command('roles:close-expired')->everyMinute()->withoutOverlapping();

// CV autofill (Phase 7): delete uploads whose form was never submitted (after 24 hours).
Schedule::command('cv:prune-uploads')->hourly()->withoutOverlapping();
// Phase 11 addition: scans of saved CVs whose CV is gone.
Schedule::command('cv:prune-scans')->dailyAt('04:00')->timezone(config('careers.timezone'))->withoutOverlapping();

// Recruitment (Phase 8): remind candidates 30 days before their Talent Network
// consent ends, then anonymise profiles whose consent has ended.
Schedule::command('talent:consent-reminders')->dailyAt('09:00')->timezone(config('careers.timezone'))->withoutOverlapping();
Schedule::command('talent:anonymise-expired')->dailyAt('03:30')->timezone(config('careers.timezone'))->withoutOverlapping();

// Candidate dashboard (Phase 11): job alert emails about newly published roles.
Schedule::command('talent:job-alerts')->hourly()->withoutOverlapping();
