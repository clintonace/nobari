<?php

use App\Filament\Resources\Candidates\Pages\ListCandidates;
use App\Models\Candidate;
use App\Support\AdminRole;
use App\Support\Talent\CandidateCsvExport;
use Illuminate\Testing\TestResponse;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Role;

/** @return list<list<string>> */
function csvRows(string $csv): array
{
    $lines = preg_split('/\R/', trim(substr($csv, 3)));

    return array_map(fn (string $line) => str_getcsv($line, escape: ''), $lines);
}

it('exports the candidates the table shows', function () {
    $this->actingAs(staffUser(AdminRole::Recruiter));
    $senior = Candidate::factory()->create(['name' => 'Ada Senior', 'experience_level' => 'senior']);
    Candidate::factory()->create(['name' => 'Bob Junior', 'experience_level' => 'junior']);

    $download = Livewire::test(ListCandidates::class)
        ->filterTable('experience_level', ['senior'])
        ->callAction('export')
        ->effects['download'];

    $csv = base64_decode($download['content']);
    $rows = csvRows($csv);

    expect($download['name'])->toStartWith('candidates-')->toEndWith('.csv')
        ->and(substr($csv, 0, 3))->toBe("\xEF\xBB\xBF")
        ->and($rows[0])->toBe(CandidateCsvExport::headings())
        ->and($rows)->toHaveCount(2)
        ->and($rows[1][0])->toBe('Ada Senior')
        ->and($rows[1][1])->toBe($senior->email);
});

it('records every export in the activity log', function () {
    $user = staffUser(AdminRole::Recruiter);
    $this->actingAs($user);
    Candidate::factory()->count(3)->create();

    Livewire::test(ListCandidates::class)->callAction('export');

    $activity = Activity::where('event', 'exported')->sole();

    expect($activity->causer->is($user))->toBeTrue()
        ->and($activity->properties['rows'])->toBe(3);
});

it('stops a spreadsheet from running a formula a candidate typed', function () {
    Candidate::factory()->create(['name' => '=HYPERLINK("https://evil.example","Click")', 'city' => '+49 trick', 'job_title' => '@SUM(1)']);

    $csv = TestResponse::fromBaseResponse(CandidateCsvExport::download(Candidate::query()))->streamedContent();
    $row = csvRows($csv)[1];

    expect($row[0])->toBe('\'=HYPERLINK("https://evil.example","Click")')
        ->and($row[3])->toBe("'+49 trick")
        ->and($row[6])->toBe("'@SUM(1)");
});

it('never contains the CV', function () {
    Candidate::factory()->withCv('secret-name.pdf')->create();

    $csv = TestResponse::fromBaseResponse(CandidateCsvExport::download(Candidate::query()))->streamedContent();

    expect($csv)->not->toContain('secret-name.pdf')->not->toContain('/cv');
});

it('is only offered to staff with the export permission', function () {
    $user = staffUser(AdminRole::Recruiter);
    Role::findByName(AdminRole::Recruiter->value)->revokePermissionTo('Export:Candidate');
    $this->actingAs($user->fresh());

    Livewire::test(ListCandidates::class)->assertActionHidden('export');
});
