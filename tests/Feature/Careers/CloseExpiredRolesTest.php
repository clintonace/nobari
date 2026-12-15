<?php

use App\Models\JobRole;
use App\Support\Careers\JobStatus;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Carbon;

it('closes published roles whose deadline has passed', function () {
    $expired = JobRole::factory()->pastDeadline()->create();
    $open = JobRole::factory()->create();
    $lastDay = JobRole::factory()->create(['deadline' => JobRole::today()]);
    $draft = JobRole::factory()->draft()->pastDeadline()->create();
    $noDeadline = JobRole::factory()->create(['deadline' => null]);

    $this->artisan('roles:close-expired')
        ->expectsOutputToContain('Closed 1 role.')
        ->assertSuccessful();

    expect($expired->fresh()->status)->toBe(JobStatus::Closed)
        ->and($expired->fresh()->closed_at)->not->toBeNull()
        ->and($open->fresh()->status)->toBe(JobStatus::Published)
        ->and($lastDay->fresh()->status)->toBe(JobStatus::Published)
        ->and($draft->fresh()->status)->toBe(JobStatus::Draft)
        ->and($noDeadline->fresh()->status)->toBe(JobStatus::Published);
});

it('closes a role once its deadline day has ended in the careers timezone', function () {
    config(['careers.timezone' => 'Europe/Berlin']);
    $role = JobRole::factory()->create(['deadline' => '2027-01-09']);

    // 23:30 in Berlin on the deadline day: still open.
    $this->travelTo(Carbon::parse('2027-01-09 22:30:00', 'UTC'));
    $this->artisan('roles:close-expired')->assertSuccessful();
    expect($role->fresh()->status)->toBe(JobStatus::Published);

    // 00:30 in Berlin the next day: closed.
    $this->travelTo(Carbon::parse('2027-01-09 23:30:00', 'UTC'));
    $this->artisan('roles:close-expired')->expectsOutputToContain('Closed 1 role.');
    expect($role->fresh()->status)->toBe(JobStatus::Closed);
});

it('says when there is nothing to close', function () {
    JobRole::factory()->create();

    $this->artisan('roles:close-expired')->expectsOutputToContain('No roles to close.')->assertSuccessful();
});

it('turns the role page into a closed page and drops the role from the listing', function () {
    $this->useLocale('en');
    JobRole::factory()->create(['slug' => 'data-analyst', 'title' => ['en' => 'Data Analyst'], 'deadline' => JobRole::today()]);

    $this->get('/en/careers')->assertSee('Data Analyst');
    $this->get('/en/careers/data-analyst')->assertSee('Apply now');

    $this->travel(1)->days();
    $this->artisan('roles:close-expired');

    $this->get('/en/careers')->assertDontSee('Data Analyst');
    $this->get('/en/careers/data-analyst')->assertOk()->assertSee('This role is closed');
});

it('runs every minute from the scheduler, without overlapping', function () {
    $event = collect(app(Schedule::class)->events())
        ->first(fn (Event $event) => str_contains($event->command, 'roles:close-expired'));

    expect($event)->not->toBeNull()
        ->and($event->expression)->toBe('* * * * *')
        ->and($event->withoutOverlapping)->toBeTrue();
});
