<?php

use App\Filament\Resources\Candidates\CandidateResource;
use App\Filament\Resources\Candidates\Pages\ViewCandidate;
use App\Jobs\IndexCvTextJob;
use App\Jobs\ScanStoredCvJob;
use App\Livewire\Account\CvManager;
use App\Mail\CandidateVerificationMail;
use App\Models\Candidate;
use App\Models\CandidateCv;
use App\Services\Recruitment\Anonymiser;
use App\Services\Security\ClamAv;
use App\Support\AdminRole;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;

/*
| "My CV" (Phase 11): replacing the CV keeps the old one as a version.
| Recruiters always get the newest; versions stay in the history.
*/

beforeEach(function () {
    $this->useLocale('en');
    Storage::fake('cvs');
    Storage::disk('cvs')->put('old-cv.pdf', '%PDF-1.4 old');
    $this->candidate = accountCandidate(['name' => 'Ada Lovelace']);
    $this->candidate->forceFill([
        'cv_path' => 'old-cv.pdf', 'cv_original_name' => 'ada-2025.pdf', 'cv_mime' => 'application/pdf',
        'cv_size' => 12, 'cv_uploaded_at' => now()->subYear(),
    ])->save();
});

function replaceCv(Candidate $candidate, ?UploadedFile $file = null)
{
    return Livewire::actingAs($candidate, 'candidate')
        ->test(CvManager::class)
        ->set('cv', $file ?? pdfUpload('ada-2026.pdf'))
        ->call('save');
}

it('shows the current CV and the page in both languages', function (string $locale) {
    $this->useLocale($locale)
        ->actingAs($this->candidate, 'candidate')
        ->get(accountUrl('account_cv', $locale))
        ->assertOk()
        ->assertSeeLivewire(CvManager::class)
        ->assertSee('ada-2025.pdf')
        ->assertSee(__('account.cv.history', [], $locale));
})->with('locales');

it('replaces the CV and keeps the old one in the history (checklist)', function () {
    Queue::fake([IndexCvTextJob::class]);

    replaceCv($this->candidate)->assertHasNoErrors()->assertSet('replaced', true)->assertSee('ada-2025.pdf');

    $candidate = $this->candidate->refresh();
    $version = CandidateCv::sole();

    expect($candidate->cv_original_name)->toBe('ada-2026.pdf')
        ->and($candidate->cv_path)->not->toBe('old-cv.pdf')
        ->and($candidate->cv_uploaded_at->isToday())->toBeTrue()
        ->and($version->candidate_id)->toBe($candidate->id)
        ->and($version->path)->toBe('old-cv.pdf')
        ->and($version->original_name)->toBe('ada-2025.pdf')
        ->and(Activity::query()->where('event', 'cv_replaced')->exists())->toBeTrue();

    Storage::disk('cvs')->assertExists('old-cv.pdf');
    Storage::disk('cvs')->assertExists($candidate->cv_path);
    Queue::assertPushed(IndexCvTextJob::class, fn ($job) => $job->candidateId === $candidate->id);

    // Recruiters download the new CV; the old one from the history.
    $this->actingAs(staffUser(AdminRole::Recruiter), 'web');

    expect($this->get(CandidateResource::cvDownloadUrl($candidate))->assertOk()->streamedContent())
        ->toBe(Storage::disk('cvs')->get($candidate->cv_path))
        ->and($this->get(CandidateResource::cvDownloadUrl($candidate, $version))->assertOk()->streamedContent())
        ->toBe('%PDF-1.4 old');

    Livewire::test(ViewCandidate::class, ['record' => $candidate->getRouteKey()])
        ->assertSee(__('admin.candidates.fields.cv_history'))
        ->assertSee('ada-2025.pdf');
});

it('keeps every version, newest first', function () {
    replaceCv($this->candidate);
    replaceCv($this->candidate->refresh(), pdfUpload('ada-2027.pdf'));

    expect($this->candidate->refresh()->cvVersions->pluck('original_name')->all())->toBe(['ada-2026.pdf', 'ada-2025.pdf']);
});

it('takes PDFs only, like the Talent Network form', function () {
    replaceCv($this->candidate, UploadedFile::fake()->create('cv.docx', 20, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'))
        ->assertHasErrors('cv');

    expect($this->candidate->refresh()->cv_path)->toBe('old-cv.pdf')
        ->and(CandidateCv::count())->toBe(0);
});

it('never draws the save button disabled, so it works once the upload has finished', function () {
    // wire:loading.attr="disabled" puts back the state the button had when the upload
    // started: a button drawn disabled before the upload stayed disabled after it.
    $html = Livewire::actingAs($this->candidate, 'candidate')->test(CvManager::class)->html();
    $button = str($html)->match('/<button[^>]*type="submit"[^>]*>/')->toString();

    expect($button)->toContain('wire:loading.attr="disabled"')
        ->and(preg_replace('/wire:loading\.attr="disabled"/', '', $button))->not->toContain('disabled');
});

it('asks for a file when Save is pressed without one', function () {
    Livewire::actingAs($this->candidate, 'candidate')
        ->test(CvManager::class)
        ->call('save')
        ->assertHasErrors(['cv' => 'required'])
        ->assertSee(__('talent.errors.cv_required'));

    expect($this->candidate->refresh()->cv_path)->toBe('old-cv.pdf');
});

it('scans the new CV with ClamAV and brings the old one back if it is infected', function () {
    $clamAv = fakeClamAv();
    Queue::fake([ScanStoredCvJob::class]);

    replaceCv($this->candidate)->assertHasNoErrors();
    $newPath = $this->candidate->refresh()->cv_path;

    Queue::assertPushed(ScanStoredCvJob::class, fn ($job) => $job->path === $newPath);

    app()->instance(ClamAv::class, fakeClamAv('Eicar-Test-Signature'));
    (new ScanStoredCvJob($this->candidate->id, $newPath))->handle(app(ClamAv::class));

    $candidate = $this->candidate->refresh();
    expect($candidate->cv_path)->toBe('old-cv.pdf')
        ->and($candidate->cv_original_name)->toBe('ada-2025.pdf')
        ->and(CandidateCv::count())->toBe(0);
    Storage::disk('cvs')->assertMissing($newPath);
});

it('lets candidates download their own CV and versions', function () {
    replaceCv($this->candidate);
    $version = CandidateCv::sole();

    $this->actingAs($this->candidate->refresh(), 'candidate');

    $this->get(accountUrl('account_cv_download', 'en', ['version' => 'current']))->assertOk()->assertDownload();
    expect($this->get(accountUrl('account_cv_download', 'en', ['version' => $version->id]))->assertOk()->streamedContent())
        ->toBe('%PDF-1.4 old');
});

it('keeps the old CV when a confirmed candidate sends the Talent Network form again', function () {
    Mail::fake();
    $this->candidate->forceFill(['email' => 'ada@example.com'])->save();

    filledTalentForm()->call('submit')->assertHasNoErrors();
    $this->get(CandidateVerificationMail::url($this->candidate->refresh()));

    expect($this->candidate->refresh()->cv_path)->not->toBe('old-cv.pdf')
        ->and(CandidateCv::sole()->path)->toBe('old-cv.pdf');
    Storage::disk('cvs')->assertExists('old-cv.pdf');
});

it('deletes the versions with the profile', function () {
    replaceCv($this->candidate);
    $current = $this->candidate->refresh()->cv_path;

    $this->candidate->delete();

    Storage::disk('cvs')->assertMissing('old-cv.pdf');
    Storage::disk('cvs')->assertMissing($current);
    expect(CandidateCv::count())->toBe(0);
});

it('removes the versions when the profile is anonymised', function () {
    replaceCv($this->candidate);

    app(Anonymiser::class)->anonymise($this->candidate->refresh());

    Storage::disk('cvs')->assertMissing('old-cv.pdf');
    expect(CandidateCv::count())->toBe(0)
        ->and($this->candidate->refresh()->password)->toBeNull();
});
