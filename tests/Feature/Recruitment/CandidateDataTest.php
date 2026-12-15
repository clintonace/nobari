<?php

use App\Filament\Resources\Candidates\CandidateResource;
use App\Filament\Resources\Candidates\Pages\ViewCandidate;
use App\Models\Application;
use App\Models\Candidate;
use App\Models\CandidateNote;
use App\Models\Consent;
use App\Models\EmailLog;
use App\Models\Tag;
use App\Services\Recruitment\CandidateDataExport;
use App\Support\AdminRole;
use App\Support\Talent\ApplicationStatus;
use App\Support\Talent\ConsentType;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;

/** A confirmed candidate with a CV, a skill-free profile, a tag, a note and a consent. */
function candidateWithData(): Candidate
{
    Storage::fake('cvs');
    Storage::disk('cvs')->put('abc.pdf', '%PDF-1.4 the cv');

    $application = recruitmentApplication(ApplicationStatus::Received, ['name' => 'Ada Lovelace', 'statement' => 'Hello']);
    $candidate = $application->candidate;
    $candidate->forceFill(['cv_path' => 'abc.pdf', 'cv_original_name' => 'Ada CV 2026.pdf', 'cv_mime' => 'application/pdf', 'cv_size' => 15])->saveQuietly();
    $candidate->tags()->attach(Tag::named('Relocation'));
    $candidate->notes()->create(['user_id' => staffUser(AdminRole::Recruiter)->id, 'body' => 'Strong analyst']);
    $candidate->consents()->create([
        'type' => ConsentType::TalentPool, 'wording_version' => 'v1', 'locale' => 'en',
        'granted_at' => now(), 'expires_at' => now()->addMonths(24),
    ]);
    $application->update(['status' => ApplicationStatus::Shortlisted]);

    return $candidate->refresh();
}

/** @return array{json: array<string, mixed>, files: list<string>} */
function readExport(string $path): array
{
    $zip = new ZipArchive;
    $zip->open($path);
    $files = [];

    for ($i = 0; $i < $zip->numFiles; $i++) {
        $files[] = $zip->getNameIndex($i);
    }

    $json = json_decode($zip->getFromName('candidate.json'), true);
    $zip->close();

    return ['json' => $json, 'files' => $files];
}

describe('data export', function () {
    it('builds a ZIP with candidate.json and the CV', function () {
        $candidate = candidateWithData();
        $path = app(CandidateDataExport::class)->build($candidate);
        ['json' => $json, 'files' => $files] = readExport($path);
        @unlink($path);

        expect($files)->toEqualCanonicalizing(['candidate.json', 'cv/ada-cv-2026.pdf'])
            ->and($json['profile']['name'])->toBe('Ada Lovelace')
            ->and($json['profile']['email'])->toBe($candidate->email)
            ->and($json['profile']['statement'])->toBe('Hello')
            ->and($json['tags'])->toBe(['Relocation'])
            ->and($json['consents'][0]['type'])->toBe('talent_pool')
            ->and($json['applications'][0]['talent_network'])->toBeTrue()
            ->and(collect($json['applications'][0]['history'])->pluck('status')->all())->toContain('shortlisted')
            ->and($json['internal_notes'][0]['note'])->toBe('Strong analyst')
            ->and($json['cv']['files'])->toBe(['cv/ada-cv-2026.pdf']);
    });

    it('leaves the internal notes out when asked', function () {
        $path = app(CandidateDataExport::class)->build(candidateWithData(), withNotes: false);
        ['json' => $json] = readExport($path);
        @unlink($path);

        expect($json)->not->toHaveKey('internal_notes');
    });

    it('downloads from the candidate page, logs it and keeps no copy', function () {
        $candidate = candidateWithData();
        $this->actingAs($recruiter = staffUser(AdminRole::Recruiter));
        $before = glob(sys_get_temp_dir().'/candidate-export-*');

        Livewire::test(ViewCandidate::class, ['record' => $candidate->id])
            ->callAction('exportData', ['notes' => true])
            ->assertHasNoActionErrors()
            ->assertFileDownloaded('candidate-'.$candidate->id.'-'.now()->format('Y-m-d').'.zip');

        $log = Activity::query()->where('event', 'exported')->where('subject_id', $candidate->id)->sole();

        expect($log->causer_id)->toBe($recruiter->id)
            ->and($log->properties['notes'])->toBeTrue()
            ->and(glob(sys_get_temp_dir().'/candidate-export-*'))->toBe($before);
    });

    it('is only offered with the export permission', function () {
        $candidate = candidateWithData();
        $viewer = staffUser(AdminRole::ContentEditor);
        $viewer->givePermissionTo('View:Candidate', 'ViewAny:Candidate');
        $this->actingAs($viewer);

        Livewire::test(ViewCandidate::class, ['record' => $candidate->id])->assertActionHidden('exportData');
    });
});

describe('delete', function () {
    it('asks for the email address before deleting', function () {
        $candidate = candidateWithData();
        $this->actingAs(staffUser(AdminRole::SuperAdmin));

        Livewire::test(ViewCandidate::class, ['record' => $candidate->id])
            ->callAction('erase', ['confirm' => 'someone@else.example'])
            ->assertHasActionErrors(['confirm']);

        expect(Candidate::find($candidate->id))->not->toBeNull();
        Storage::disk('cvs')->assertExists('abc.pdf');
    });

    it('deletes everything, CV files included, and logs who did it and why', function () {
        $candidate = candidateWithData();
        Storage::disk('cvs')->put('pending.pdf', 'newer cv');
        $candidate->forceFill(['pending_update' => ['submitted_at' => now()->toIso8601String(), 'cv' => ['path' => 'pending.pdf']]])->saveQuietly();
        $this->actingAs($admin = staffUser(AdminRole::SuperAdmin));

        Livewire::test(ViewCandidate::class, ['record' => $candidate->id])
            ->callAction('erase', ['confirm' => strtoupper($candidate->email), 'reason' => 'Erasure request by email'])
            ->assertHasNoActionErrors()
            ->assertRedirect(CandidateResource::getUrl());

        Storage::disk('cvs')->assertMissing('abc.pdf');
        Storage::disk('cvs')->assertMissing('pending.pdf');

        $log = Activity::query()->where('event', 'erased')->sole();

        expect(Candidate::count())->toBe(0)
            ->and(Application::count())->toBe(0)
            ->and(Consent::count())->toBe(0)
            ->and(CandidateNote::count())->toBe(0)
            ->and(EmailLog::count())->toBe(0)
            ->and($log->causer_id)->toBe($admin->id)
            ->and($log->properties->all())->toEqual(['candidate' => $candidate->id, 'reason' => 'Erasure request by email', 'cv_files' => 2])
            ->and(json_encode($log->properties))->not->toContain($candidate->email)
            ->and(Activity::query()->where('event', 'deleted')->where('subject_type', Candidate::class)->count())->toBe(0);
    });

    it('is not offered to recruiters', function () {
        $candidate = candidateWithData();
        $this->actingAs(staffUser(AdminRole::Recruiter));

        Livewire::test(ViewCandidate::class, ['record' => $candidate->id])->assertActionHidden('erase');
    });
});
