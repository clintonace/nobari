<?php

use App\Filament\Pages\RecruitmentBoard;
use App\Filament\Resources\Applications\Pages\ListApplications;
use App\Filament\Resources\Candidates\Pages\ListCandidates;
use App\Models\Candidate;
use App\Models\Skill;
use App\Models\Tag;
use App\Support\AdminRole;
use Livewire\Livewire;

/*
| Full-text search (Phase 8) across the CV text and the profile, on the real
| MySQL FULLTEXT index. Rows must be committed for the index to see them, so
| this suite empties the tables after each test instead of rolling back
| (tests/Pest.php).
*/

/** A confirmed candidate whose CV says $cvText. */
function searchable(array $attributes, ?string $cvText = null): Candidate
{
    $candidate = recruitmentApplication(candidate: $attributes)->candidate;

    if ($cvText !== null) {
        $candidate->forceFill(['cv_text' => $cvText, 'cv_indexed_at' => now()])->saveQuietly();
    }

    return $candidate;
}

beforeEach(fn () => $this->actingAs(staffUser(AdminRole::Recruiter)));

it('finds the CVs that mention "Power BI", and not those with the words apart', function () {
    $match = searchable(['name' => 'Ada Lovelace'], "Experience\nBuilt dashboards in Power BI and SQL for finance.");
    $apart = searchable(['name' => 'Bob Power'], 'Power plant engineer. BIM modelling.');
    $none = searchable(['name' => 'Carol Clerk'], 'Bookkeeping and payroll.');

    expect(Candidate::query()->matching('Power BI')->pluck('id')->all())->toBe([$match->id])
        ->and(Candidate::query()->matching('power bi')->pluck('id')->all())->toBe([$match->id]);

    Livewire::test(ListCandidates::class)
        ->searchTable('Power BI')
        ->assertCanSeeTableRecords([$match])
        ->assertCanNotSeeTableRecords([$apart, $none]);
});

it('searches name, email, job title, city and skills', function (string $search) {
    $match = searchable(['name' => 'Ada Lovelace', 'email' => 'ada@analytical.example', 'job_title' => 'Engine Analyst', 'city' => 'Marlow']);
    $match->skills()->attach(Skill::factory()->create(['name' => 'Difference Engines']));
    $other = searchable(['name' => 'Bob Smith', 'email' => 'bob@example.com', 'job_title' => 'Clerk', 'city' => 'Leeds']);

    Livewire::test(ListCandidates::class)
        ->searchTable($search)
        ->assertCanSeeTableRecords([$match])
        ->assertCanNotSeeTableRecords([$other]);
})->with(['Lovelace', 'analytical.example', 'Engine Analyst', 'Marlow', 'Difference']);

it('finds parts of German compound words and their statement', function () {
    $match = searchable(['statement' => 'Ich suche eine Stelle in der Datenanalyse.'], 'Kenntnisse: Finanzbuchhaltung, Lohnabrechnung');
    $other = searchable([], 'Logistik und Einkauf');

    expect(Candidate::query()->matching('buchhaltung')->pluck('id')->all())->toBe([$match->id])
        ->and(Candidate::query()->matching('Datenanalyse')->pluck('id')->all())->toBe([$match->id]);
});

it('needs every term to match', function () {
    $both = searchable(['city' => 'Berlin'], 'Python developer');
    $one = searchable(['city' => 'Hamburg'], 'Python developer');

    expect(Candidate::query()->matching('python berlin')->pluck('id')->all())->toBe([$both->id]);
});

it('finds tags', function () {
    $match = searchable([]);
    $match->tags()->attach(Tag::named('Relocation'));
    searchable([]);

    expect(Candidate::query()->matching('relocation')->pluck('id')->all())->toBe([$match->id]);
});

it('is not confused by search operators', function () {
    $match = searchable([], 'C# and .NET developer');

    expect(Candidate::query()->matching('+C# -(.NET)* "')->count())->toBeLessThanOrEqual(1)
        ->and(Candidate::query()->matching('developer')->pluck('id')->all())->toBe([$match->id]);
});

it('searches the CVs from the board and the applications list', function () {
    $match = searchable(['name' => 'Ada Lovelace'], 'Power BI dashboards');
    $other = searchable(['name' => 'Bob Smith'], 'Payroll');

    Livewire::test(RecruitmentBoard::class)
        ->set('search', 'Power BI')
        ->assertSee('Ada Lovelace')
        ->assertDontSee('Bob Smith');

    Livewire::test(ListApplications::class)
        ->searchTable('Power BI')
        ->assertCanSeeTableRecords([$match->applications()->sole()])
        ->assertCanNotSeeTableRecords([$other->applications()->sole()]);
});
