<?php

use App\Models\Application;
use App\Models\Candidate;
use Illuminate\Database\Migrations\Migration;

/**
 * Candidates who joined the Talent Network without choosing a role get a
 * "general" application (no role), so they appear on the recruitment board
 * and have a status like everyone else. From Phase 8 on the registration
 * creates it; this adds it for earlier candidates.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Not a change anyone made: keep it out of the activity log.
        activity()->withoutLogs(fn () => Candidate::query()
            ->whereDoesntHave('applications')
            ->each(fn (Candidate $candidate) => Application::generalFor($candidate, $candidate->created_at)));
    }

    /** Rolling back Phase 8 removes them again (is_general goes with the previous migration). */
    public function down(): void
    {
        activity()->withoutLogs(fn () => Application::query()->where('is_general', true)->delete());
    }
};
