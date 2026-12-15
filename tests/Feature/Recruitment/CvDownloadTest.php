<?php

use App\Filament\Resources\Candidates\CandidateResource;
use App\Filament\Resources\Candidates\Pages\ViewCandidate;
use App\Models\Candidate;
use App\Support\AdminRole;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;

beforeEach(function () {
    Storage::fake('cvs');
    Storage::disk('cvs')->put('a1b2c3.pdf', '%PDF-1.4 Ada CV');
    $this->candidate = Candidate::factory()->withCv('a1b2c3.pdf')->create(['name' => 'Ada Lovelace']);
});

it('downloads the CV with a fresh link, and logs it', function () {
    $user = staffUser(AdminRole::Recruiter);

    $response = $this->actingAs($user)->get(CandidateResource::cvDownloadUrl($this->candidate));

    $response->assertOk()
        ->assertHeader('Content-Disposition', 'attachment; filename=ada-lovelace-cv.pdf')
        ->assertHeader('X-Content-Type-Options', 'nosniff');

    expect($response->headers->get('Cache-Control'))->toContain('no-store')
        ->and($response->streamedContent())->toBe('%PDF-1.4 Ada CV');

    $activity = Activity::where('event', 'cv_downloaded')->sole();

    expect($activity->subject->is($this->candidate))->toBeTrue()
        ->and($activity->causer->is($user))->toBeTrue()
        ->and($activity->properties['file'])->toBe('cv.pdf');
});

it('expires the link after the set minutes', function () {
    $url = CandidateResource::cvDownloadUrl($this->candidate);
    $this->actingAs(staffUser(AdminRole::Recruiter));

    $this->travel(config('talent.cv.link_minutes') - 1)->minutes();
    $this->get($url)->assertOk();

    $this->travel(2)->minutes();
    $this->get($url)->assertForbidden();

    expect(Activity::where('event', 'cv_downloaded')->count())->toBe(1);
});

it('refuses unsigned or altered links', function () {
    $other = Candidate::factory()->withCv('a1b2c3.pdf')->create();
    $this->actingAs(staffUser(AdminRole::Recruiter));

    $this->get('/admin/candidates/'.$this->candidate->id.'/cv')->assertForbidden();
    $this->get(str_replace('/candidates/'.$this->candidate->id.'/', '/candidates/'.$other->id.'/', CandidateResource::cvDownloadUrl($this->candidate)))->assertForbidden();
});

it('refuses staff who may not see candidates, even with a valid link', function () {
    $this->actingAs(staffUser(AdminRole::ContentEditor))
        ->get(CandidateResource::cvDownloadUrl($this->candidate))
        ->assertForbidden();

    expect(Activity::where('event', 'cv_downloaded')->count())->toBe(0);
});

it('sends guests to the login page', function () {
    $this->get(CandidateResource::cvDownloadUrl($this->candidate))->assertRedirect('/admin/login');
});

it('says not found when the file is gone', function () {
    Storage::disk('cvs')->delete('a1b2c3.pdf');

    $this->actingAs(staffUser(AdminRole::Recruiter))
        ->get(CandidateResource::cvDownloadUrl($this->candidate))
        ->assertNotFound();
});

it('opens a freshly signed link from the profile', function () {
    $this->actingAs(staffUser(AdminRole::Recruiter));

    $redirect = Livewire::test(ViewCandidate::class, ['record' => $this->candidate->id])
        ->callAction('downloadCv')
        ->effects['redirect'];

    expect($redirect)->toContain('/admin/candidates/'.$this->candidate->id.'/cv?expires=')
        ->toContain('signature=');
});

it('offers no download without a CV', function () {
    $this->actingAs(staffUser(AdminRole::Recruiter));

    Livewire::test(ViewCandidate::class, ['record' => Candidate::factory()->create()->id])
        ->assertActionHidden('downloadCv');
});
