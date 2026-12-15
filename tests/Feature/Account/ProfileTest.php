<?php

use App\Livewire\Account\ProfileForm;
use App\Models\Skill;
use App\Support\Talent\GermanLevel;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;

/*
| "My profile" (Phase 11): the registration fields plus the German level.
*/

beforeEach(fn () => $this->useLocale('en'));

it('shows the profile page in both languages', function (string $locale) {
    $candidate = accountCandidate(['name' => 'Ada Lovelace']);

    $response = $this->useLocale($locale)
        ->actingAs($candidate, 'candidate')
        ->get(accountUrl('account_profile', $locale))
        ->assertOk()
        ->assertSeeLivewire(ProfileForm::class)
        ->assertSee(__('account.profile.title', [], $locale))
        ->assertSee(__('account.fields.german_level', [], $locale))
        ->assertSee('Ada Lovelace')
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow');

    expect($response->headers->get('Cache-Control'))->toContain('no-store')->toContain('private');
})->with('locales');

it('fills the form with the saved profile', function () {
    $candidate = accountCandidate(['name' => 'Ada Lovelace', 'city' => 'Berlin', 'german_level' => GermanLevel::B2]);
    $candidate->skills()->sync(Skill::idsFor(['SQL', 'Power BI']));

    Livewire::actingAs($candidate, 'candidate')
        ->test(ProfileForm::class)
        ->assertSet('name', 'Ada Lovelace')
        ->assertSet('city', 'Berlin')
        ->assertSet('germanLevel', 'b2')
        ->assertSet('skills', ['Power BI', 'SQL']);
});

it('saves changes straight away, with the German level', function () {
    $candidate = accountCandidate(['email' => 'ada@example.com']);

    Livewire::actingAs($candidate, 'candidate')
        ->test(ProfileForm::class)
        ->set([
            'name' => 'Ada King',
            'phoneCountry' => 'DE',
            'phone' => '0151 23456789',
            'country' => 'AT',
            'city' => 'Vienna',
            'discipline' => 'ai',
            'jobTitle' => 'ML Engineer',
            'experience' => 'senior',
            'skills' => ['Python', 'PyTorch'],
            'arrangement' => 'remote',
            'availability' => 'immediately',
            'linkedin' => 'https://www.linkedin.com/in/ada',
            'germanLevel' => 'c1',
            'preferredLocale' => 'de',
        ])
        ->call('save')
        ->assertHasNoErrors()
        ->assertSet('saved', true)
        ->assertSee(__('account.profile.saved'));

    $candidate->refresh();

    expect($candidate->name)->toBe('Ada King')
        ->and($candidate->email)->toBe('ada@example.com')
        ->and($candidate->phone)->toBe('+4915123456789')
        ->and($candidate->city)->toBe('Vienna')
        ->and($candidate->discipline->value)->toBe('ai')
        ->and($candidate->german_level)->toBe(GermanLevel::C1)
        ->and($candidate->preferred_locale)->toBe('de')
        ->and($candidate->pending_update)->toBeNull()
        ->and($candidate->skills->pluck('name')->all())->toEqualCanonicalizing(['PyTorch', 'Python'])
        ->and(Activity::query()->where('event', 'profile_updated')->where('subject_id', $candidate->id)->exists())->toBeTrue();
});

it('checks the answers like the Talent Network form', function (array $input, string $field) {
    Livewire::actingAs(accountCandidate(), 'candidate')
        ->test(ProfileForm::class)
        ->set($input)
        ->call('save')
        ->assertHasErrors($field);
})->with([
    'no name' => [['name' => ''], 'name'],
    'bad phone' => [['phone' => 'call me'], 'phone'],
    'unknown country' => [['country' => 'XX'], 'country'],
    'unknown field' => [['discipline' => 'cooking'], 'discipline'],
    'no skills' => [['skills' => []], 'skills'],
    'not LinkedIn' => [['linkedin' => 'https://example.com/ada'], 'linkedin'],
    'unknown German level' => [['germanLevel' => 'z9'], 'germanLevel'],
]);

it('adds and removes skills', function () {
    Livewire::actingAs(accountCandidate(), 'candidate')
        ->test(ProfileForm::class)
        ->set('skills', [])
        ->call('addSkill', 'Tableau')
        ->call('addSkill', 'tableau')
        ->assertSet('skills', ['Tableau'])
        ->call('removeSkill', 0)
        ->assertSet('skills', []);
});

it('is only for logged-in candidates', function () {
    $this->get(accountUrl('account_profile'))->assertRedirect(accountUrl('account_login'));
});
