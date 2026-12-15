<?php

use App\Filament\Resources\Candidates\CandidateResource;
use App\Models\Candidate;
use App\Support\AdminRole;

/*
| The candidate page in the admin shows whether the CV filled in the form
| (autofill_used) and how many of those fields were changed (Phase 7).
*/

it('shows whether autofill was used and how many fields were changed', function (bool $used, int $edited, string $text) {
    $candidate = Candidate::factory()->verified()->withCv('cv.pdf')->create(['autofill_used' => $used, 'fields_edited_count' => $edited]);

    $this->actingAs(staffUser(AdminRole::Recruiter))
        ->get(CandidateResource::getUrl('view', ['record' => $candidate]))
        ->assertOk()
        ->assertSee('Filled in from the CV')
        ->assertSee($text);
})->with([
    [true, 2, 'Yes, 2 fields changed afterwards'],
    [true, 0, 'Yes, nothing changed afterwards'],
    [false, 0, 'No, filled in by hand'],
]);
