<?php

use App\Models\JobRole;
use App\Support\Careers\JobStatus;
use App\Support\PageCache;
use App\Support\TranslationStatus;
use Illuminate\Support\Carbon;

it('tidies the slug and country, and stamps publish and close times', function () {
    $role = JobRole::factory()->draft()->create(['slug' => 'Senior Data Analyst ', 'country' => 'de']);

    expect($role->slug)->toBe('senior-data-analyst')
        ->and($role->country)->toBe('DE')
        ->and($role->published_at)->toBeNull();

    $role->update(['status' => JobStatus::Published]);
    expect($role->published_at)->not->toBeNull();

    $role->update(['status' => JobStatus::Closed]);
    expect($role->closed_at)->not->toBeNull();

    $role->update(['status' => JobStatus::Published, 'deadline' => now()->addWeek()->toDateString()]);
    expect($role->closed_at)->toBeNull();
});

it('drops the salary currency and period when there is no salary', function () {
    $role = JobRole::factory()->create(['salary_currency' => 'EUR', 'salary_period' => 'year']);

    expect($role->salary_currency)->toBeNull()
        ->and($role->salary_period)->toBeNull()
        ->and($role->salaryText())->toBeNull();
});

it('formats salary ranges', function (?int $min, ?int $max, string $expected) {
    $role = JobRole::factory()->withSalary($min ?? 0, $max)->make(['salary_min' => $min]);

    expect($role->salaryText('en'))->toBe($expected);
})->with([
    'range' => [45000, 55000, '€45,000–€55,000 per year'],
    'from' => [45000, null, 'from €45,000 per year'],
    'up to' => [null, 55000, 'up to €55,000 per year'],
    'fixed' => [50000, 50000, '€50,000 per year'],
]);

it('builds translated public URLs', function () {
    $role = JobRole::factory()->make(['slug' => 'data-analyst']);

    expect($role->publicUrl('en'))->toBe(url('/en/careers/data-analyst'))
        ->and($role->publicUrl('de'))->toBe(url('/de/karriere/data-analyst'));
});

it('flags German as missing until it is written and approved', function () {
    $role = JobRole::factory()->create();

    expect($role->translationStatus('de'))->toBe(TranslationStatus::Missing);
});

it('clears the cached home and role pages when a role is saved', function () {
    $this->useLocale('en');
    $role = JobRole::factory()->create(['slug' => 'data-analyst', 'title' => ['en' => 'Data Analyst']]);

    foreach (['/en', '/en/careers/data-analyst'] as $path) {
        $this->get($path)->assertHeader('X-Page-Cache', 'miss');
        $this->get($path)->assertHeader('X-Page-Cache', 'hit');
    }

    $role->update(['title' => ['en' => 'Lead Data Analyst']]);

    $this->get('/en')->assertHeader('X-Page-Cache', 'miss')->assertSee('Lead Data Analyst');
    $this->get('/en/careers/data-analyst')->assertHeader('X-Page-Cache', 'miss')->assertSee('Lead Data Analyst');
});

it('does not cache pages past the end of the next deadline day', function () {
    config(['page-cache.ttl' => 86400, 'careers.timezone' => 'Europe/Berlin']);
    $this->travelTo(Carbon::parse('2027-01-09 22:00:00', 'UTC')); // 23:00 in Berlin

    JobRole::factory()->create(['deadline' => '2027-01-09']);

    expect(PageCache::ttl())->toBe(3600);
});

it('never keeps a publish date on a draft', function () {
    $role = JobRole::factory()->create(['published_at' => now()->addWeek()]);

    expect($role->isScheduled())->toBeTrue();

    $role->update(['status' => JobStatus::Draft]);

    expect($role->published_at)->toBeNull()
        ->and($role->isScheduled())->toBeFalse();
});
