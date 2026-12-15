<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Recruitment management (Phase 8):
 * - applications: the reviewer, when the status last changed, and whether it
 *   is a "general" one (Talent Network, no role: job_role_id is also empty
 *   for an application whose role was deleted, so it cannot tell them apart);
 * - candidates: the CV's text for search, and when a profile was anonymised;
 * - consents: when the "your consent ends soon" reminder went out;
 * - internal notes (author and time) and tags.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('applications', function (Blueprint $table) {
            $table->boolean('is_general')->default(false)->after('job_role_id');
            $table->foreignId('reviewer_id')->nullable()->after('status')->constrained('users')->nullOnDelete();
            $table->timestamp('status_changed_at')->nullable()->after('reviewer_id');
        });

        Schema::table('candidates', function (Blueprint $table) {
            $table->longText('cv_text')->nullable()->after('cv_uploaded_at');
            $table->timestamp('cv_indexed_at')->nullable()->after('cv_text');
            $table->timestamp('anonymised_at')->nullable()->after('pending_update');
        });

        Schema::table('consents', function (Blueprint $table) {
            $table->timestamp('reminder_sent_at')->nullable()->after('withdrawn_at');
        });

        Schema::create('candidate_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('candidate_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->text('body');
            $table->timestamps();
        });

        Schema::create('tags', function (Blueprint $table) {
            $table->id();
            $table->string('name', 50);
            $table->string('slug', 60)->unique();
            $table->timestamps();
        });

        Schema::create('candidate_tag', function (Blueprint $table) {
            $table->foreignId('candidate_id')->constrained()->cascadeOnDelete();
            $table->foreignId('tag_id')->constrained()->cascadeOnDelete();
            $table->primary(['candidate_id', 'tag_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('candidate_tag');
        Schema::dropIfExists('tags');
        Schema::dropIfExists('candidate_notes');

        Schema::table('consents', fn (Blueprint $table) => $table->dropColumn('reminder_sent_at'));
        Schema::table('candidates', fn (Blueprint $table) => $table->dropColumn(['cv_text', 'cv_indexed_at', 'anonymised_at']));
        Schema::table('applications', function (Blueprint $table) {
            $table->dropConstrainedForeignId('reviewer_id');
            $table->dropColumn(['is_general', 'status_changed_at']);
        });
    }
};
