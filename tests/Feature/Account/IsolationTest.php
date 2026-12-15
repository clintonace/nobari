<?php

use App\Livewire\Account\CvManager;
use App\Livewire\Account\ProfileForm;
use App\Livewire\Account\SecuritySettings;
use App\Models\CandidateCv;
use App\Models\JobRole;
use App\Support\Talent\ApplicationStatus;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

/*
| Candidates never see each other's data (Phase 11). Every dashboard page
| works from the logged-in candidate; the only ids in URLs (CV versions) are
| looked up through that candidate, so changing one finds nothing.
*/

beforeEach(function () {
    $this->useLocale('en');
    Storage::fake('cvs');

    $this->ada = accountCandidate(['name' => 'Ada Lovelace', 'job_title' => 'Analyst Ada']);
    $this->bob = accountCandidate(['name' => 'Bob Builder', 'job_title' => 'Engineer Bob', 'cv_path' => 'bob.pdf', 'cv_original_name' => 'bob-cv.pdf']);
    Storage::disk('cvs')->put('bob.pdf', '%PDF bob');
    Storage::disk('cvs')->put('bob-old.pdf', '%PDF bob old');
    $this->bobVersion = $this->bob->cvVersions()->create(['path' => 'bob-old.pdf', 'original_name' => 'bob-old.pdf', 'replaced_at' => now()]);

    // Closed, so it can never appear among Ada's "open roles for you": only Bob's application names it.
    $role = JobRole::factory()->closed()->create(['title' => ['en' => 'Secret Role For Bob']]);
    $this->bob->applications()->create(['job_role_id' => $role->id, 'role_title' => 'Secret Role For Bob', 'status' => ApplicationStatus::Shortlisted, 'applied_at' => now()]);
    // Phase 11 addition: "Education & experience".
    $this->bob->educations()->create(['qualification' => 'Engineer Bob Diploma', 'institution' => 'Bob School', 'position' => 0]);
    $this->bob->experiences()->create(['job_title' => 'Engineer Bob Job', 'employer' => 'Bob Ltd', 'started_on' => '2015-01-01', 'is_current' => true, 'position' => 0]);
});

it('shows only the logged-in candidate on every page', function (string $page) {
    $this->actingAs($this->ada, 'candidate')
        ->get(accountUrl($page))
        ->assertOk()
        ->assertSee('Ada Lovelace')
        ->assertDontSee('Bob Builder')
        ->assertDontSee('Engineer Bob')
        ->assertDontSee('bob-cv.pdf')
        ->assertDontSee('Secret Role For Bob');
})->with(['account', 'account_profile', 'account_background', 'account_cv', 'account_inbox', 'account_applications', 'account_alerts', 'account_security', 'account_data']);

it('finds nothing when another candidate\'s CV version is put in the URL (checklist)', function () {
    $this->actingAs($this->ada, 'candidate');

    $this->get(accountUrl('account_cv_download', 'en', ['version' => $this->bobVersion->id]))->assertNotFound();
    $this->get(accountUrl('account_cv_download', 'en', ['version' => 'current']))->assertNotFound();
    $this->get(accountUrl('account_cv_download', 'en', ['version' => 999999]))->assertNotFound();
});

it('has no candidate id in any dashboard URL to change', function () {
    $routes = collect(app('router')->getRoutes()->getRoutes())
        ->filter(fn ($route) => str_starts_with((string) $route->getName(), 'account'));

    expect($routes)->not->toBeEmpty();

    foreach ($routes as $route) {
        // version (a CV) and message (Phase 11 inbox) are looked up through the
        // logged-in candidate's own relations: another candidate's is a 404.
        expect($route->parameterNames())->each->toBeIn(['slug', 'version', 'message']);
    }
});

it('ignores a candidate id sent to the Livewire components', function () {
    // The components have no candidate id to set; each request uses the login.
    foreach ([ProfileForm::class, CvManager::class, SecuritySettings::class] as $component) {
        expect(property_exists($component, 'candidateId'))->toBeFalse()
            ->and(property_exists($component, 'candidate'))->toBeFalse();
    }

    Livewire::actingAs($this->ada, 'candidate')
        ->test(ProfileForm::class)
        ->assertSet('name', 'Ada Lovelace')
        ->set([
            'name' => 'Ada Changed',
            'phoneCountry' => 'DE',
            'phone' => '0151 23456789',
            'country' => 'DE',
            'city' => 'Berlin',
            'discipline' => 'ai',
            'jobTitle' => 'Analyst',
            'experience' => 'mid',
            'skills' => ['SQL'],
            'arrangement' => 'remote',
            'availability' => 'immediately',
            'preferredLocale' => 'en',
        ])
        ->call('save')
        ->assertHasNoErrors();

    expect($this->bob->refresh()->name)->toBe('Bob Builder')
        ->and($this->ada->refresh()->name)->toBe('Ada Changed');
});

it('does not let a guest use the components', function () {
    Livewire::test(ProfileForm::class)->assertForbidden();
});

it('exports only the candidate\'s own data', function () {
    $response = $this->actingAs($this->ada, 'candidate')
        ->post(accountUrl('account_data_download'), ['password' => ACCOUNT_PASSWORD])
        ->assertOk();

    $path = tempnam(sys_get_temp_dir(), 'test-zip');
    file_put_contents($path, $response->streamedContent());
    $zip = new ZipArchive;
    $zip->open($path);
    $json = $zip->getFromName('candidate.json');
    $zip->close();
    unlink($path);

    expect($json)->toContain('Ada Lovelace')->not->toContain('Bob Builder')->not->toContain('Secret Role For Bob');
    expect(CandidateCv::query()->where('candidate_id', $this->bob->id)->exists())->toBeTrue();
});
