<?php

use App\Models\Candidate;
use App\Models\CandidateCv;
use App\Models\CandidateNote;
use App\Support\AdminRole;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;

/*
| "My data" (Phase 11): download everything we hold, or delete the account.
| Both need the password typed again.
*/

beforeEach(function () {
    $this->useLocale('en');
    Storage::fake('cvs');
});

/** The file names and contents of a downloaded ZIP. @return array<string, string> */
function zipEntries(TestResponse $response): array
{
    $path = tempnam(sys_get_temp_dir(), 'test-zip');
    file_put_contents($path, $response->streamedContent());

    $zip = new ZipArchive;
    $zip->open($path);
    $entries = [];

    for ($i = 0; $i < $zip->numFiles; $i++) {
        $name = $zip->getNameIndex($i);
        $entries[$name] = (string) $zip->getFromIndex($i);
    }

    $zip->close();
    unlink($path);

    return $entries;
}

function candidateWithFiles(): Candidate
{
    $candidate = accountCandidate(['name' => 'Ada Lovelace', 'cv_path' => 'current.pdf', 'cv_original_name' => 'ada-2026.pdf']);
    Storage::disk('cvs')->put('current.pdf', '%PDF current');
    Storage::disk('cvs')->put('old.pdf', '%PDF old');
    $candidate->cvVersions()->create(['path' => 'old.pdf', 'original_name' => 'ada-2025.pdf', 'replaced_at' => now()]);

    return $candidate;
}

it('shows the page', function (string $locale) {
    $this->useLocale($locale)
        ->actingAs(accountCandidate(), 'candidate')
        ->get(accountUrl('account_data', $locale))
        ->assertOk()
        ->assertSee(__('account.data.download_title', [], $locale))
        ->assertSee(__('account.data.delete_title', [], $locale));
})->with('locales');

describe('download my data', function () {
    it('needs the password', function () {
        $this->actingAs(accountCandidate(), 'candidate');

        $this->post(accountUrl('account_data_download'))->assertSessionHasErrorsIn('download', 'password');
        $this->post(accountUrl('account_data_download'), ['password' => 'wrong-password-1'])->assertSessionHasErrorsIn('download', 'password');
    });

    it('gives a ZIP with the profile and every CV version, without internal notes', function () {
        $candidate = candidateWithFiles();
        CandidateNote::query()->create(['candidate_id' => $candidate->id, 'user_id' => staffUser(AdminRole::Recruiter)->id, 'body' => 'Staff-only remark']);

        $response = $this->actingAs($candidate, 'candidate')
            ->post(accountUrl('account_data_download'), ['password' => ACCOUNT_PASSWORD])
            ->assertOk()
            ->assertDownload();

        $entries = zipEntries($response);
        $json = collect($entries)->first(fn ($content, $name) => str_ends_with($name, '.json'));

        expect(array_keys($entries))->toContain('cv/ada-2026.pdf', 'cv-previous-1/ada-2025.pdf')
            ->and($entries['cv-previous-1/ada-2025.pdf'])->toBe('%PDF old')
            ->and($json)->toContain('Ada Lovelace')
            ->and($json)->not->toContain('internal_notes')
            ->and($json)->not->toContain('Staff-only remark');
    });

    it('is for logged-in candidates only', function () {
        $this->post(accountUrl('account_data_download'), ['password' => ACCOUNT_PASSWORD])->assertRedirect(accountUrl('account_login'));
    });
});

describe('delete my account', function () {
    it('needs the password and the tick', function () {
        $candidate = candidateWithFiles();
        $this->actingAs($candidate, 'candidate');

        $this->delete(accountUrl('account_data'), ['confirm' => '1'])->assertSessionHasErrorsIn('delete', 'password');
        $this->delete(accountUrl('account_data'), ['password' => 'wrong-password-1', 'confirm' => '1'])->assertSessionHasErrorsIn('delete', 'password');
        $this->delete(accountUrl('account_data'), ['password' => ACCOUNT_PASSWORD])
            ->assertSessionHasErrorsIn('delete', ['confirm' => __('account.data.delete_confirm_required')]);

        expect(Candidate::query()->whereKey($candidate->id)->exists())->toBeTrue();
        $this->assertAuthenticatedAs($candidate, 'candidate');
    });

    it('deletes the profile and every CV, then logs out', function () {
        $candidate = candidateWithFiles();

        $this->actingAs($candidate, 'candidate')
            ->delete(accountUrl('account_data'), ['password' => ACCOUNT_PASSWORD, 'confirm' => '1'])
            ->assertRedirect(accountUrl('account_deleted'));

        expect(Candidate::query()->whereKey($candidate->id)->exists())->toBeFalse()
            ->and(CandidateCv::query()->where('candidate_id', $candidate->id)->exists())->toBeFalse();
        Storage::disk('cvs')->assertMissing('current.pdf');
        Storage::disk('cvs')->assertMissing('old.pdf');
        $this->assertGuest('candidate');

        $this->get(accountUrl('account_deleted'))->assertOk()->assertSee(__('account.deleted.title'));
        $this->get(accountUrl('account'))->assertRedirect(accountUrl('account_login'));
    });
});
