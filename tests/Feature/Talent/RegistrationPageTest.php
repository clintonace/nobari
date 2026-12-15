<?php

use App\Livewire\TalentRegistration;
use App\Models\JobRole;
use App\Support\Careers\JobStatus;
use Livewire\Livewire;

// Phase 11 addition: steps 4 (education) and 5 (work experience) are optional, after Submit.
it('shows the five-step form in both languages', function (string $locale) {
    $html = $this->useLocale($locale)
        ->get(localizedPath('join', $locale))
        ->assertOk()
        ->assertSeeLivewire(TalentRegistration::class)
        ->assertSee(e(__('pages.join.heading', [], $locale)), false)
        ->assertSee(e(__('talent.steps.about', [], $locale)), false)
        ->assertSee(e(__('talent.steps.experience', [], $locale)), false)
        ->assertSee(e(__('talent.steps.submit', [], $locale)), false)
        ->assertSee(e(__('talent.steps.education', [], $locale)), false)
        ->assertSee(e(__('talent.steps.work', [], $locale)), false)
        ->assertSee(e(__('talent.step_counter', ['current' => 1, 'total' => 5], $locale)), false)
        ->assertSee('role="progressbar"', false)
        ->assertHeaderMissing('X-Robots-Tag')
        ->getContent();

    expect(substr_count($html, '<h1'))->toBe(1)
        ->and($html)->not->toContain('talent.')
        ->and($html)->not->toContain('noindex');
})->with('locales');

it('marks the thank-you page noindex', function (string $locale) {
    $this->useLocale($locale)
        ->get(localizedPath('join_thanks', $locale))
        ->assertOk()
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
        ->assertSee('noindex', false)
        ->assertSee(e(__('pages.join_thanks.heading', [], $locale)), false)
        ->assertSee(e(__('talent.thanks.sent', ['days' => 7], $locale)), false);
})->with('locales');

it('marks the confirmation page noindex and shows the result', function (string $status) {
    $this->useLocale('de')
        ->withSession(['talent_confirmation' => $status])
        ->get(localizedPath('join_confirmed', 'de'))
        ->assertOk()
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
        ->assertSee(e(__("talent.confirmed.{$status}.heading", [], 'de')), false);
})->with(['activated', 'updated', 'already', 'invalid']);

it('says the link is not valid when the confirmation page is opened directly', function () {
    $this->useLocale('en')
        ->get(localizedPath('join_confirmed', 'en'))
        ->assertOk()
        ->assertSee(e(__('talent.confirmed.invalid.heading', [], 'en')), false)
        ->assertSee('href="'.url(localizedPath('join', 'en')).'"', false);
});

describe('Apply Now', function () {
    it('pre-selects the role from the role page link', function () {
        $role = JobRole::factory()->create(['slug' => 'data-analyst']);

        $this->useLocale('en')
            ->get(localizedPath('careers', 'en').'/data-analyst')
            ->assertSee(e(url(localizedPath('join', 'en')).'?role=data-analyst'), false);

        Livewire::withQueryParams(['role' => 'data-analyst'])
            ->test(TalentRegistration::class)
            ->assertSet('role', 'data-analyst')
            ->set('step', 3)
            ->assertSee(e(__('talent.applying_for', ['role' => $role->translated('title', 'en')], 'en')), false);
    });

    it('ignores closed and unknown roles', function (string $slug) {
        JobRole::factory()->create(['slug' => 'closed-role', 'status' => JobStatus::Closed]);

        Livewire::withQueryParams(['role' => $slug])
            ->test(TalentRegistration::class)
            ->assertSet('role', '');
    })->with(['closed-role', 'no-such-role']);

    it('lists open roles in the role select', function () {
        $role = JobRole::factory()->create();

        Livewire::test(TalentRegistration::class)
            ->assertSee('value="'.$role->slug.'"', false)
            ->assertSee(e(__('talent.no_role')), false);
    });
});
