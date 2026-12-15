<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Talent Network candidates. One row per email address: a new submission with
 * the same email updates the profile instead of creating another.
 *
 * The CV is a file on the private "cvs" disk (cv_path is its random name).
 * pending_update holds a submission for an already confirmed profile until the
 * candidate confirms it through the emailed link.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('candidates', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('email', 190)->unique();
            $table->string('phone', 16);
            $table->char('country', 2);
            $table->string('city', 80);
            $table->string('discipline', 30);
            $table->string('job_title', 120);
            $table->string('experience_level', 20);
            $table->string('preferred_role', 120)->nullable();
            $table->string('linkedin_url', 255)->nullable();
            $table->string('portfolio_url', 255)->nullable();
            $table->string('availability', 20);
            $table->string('work_arrangement', 20);
            $table->text('statement')->nullable();
            $table->string('preferred_locale', 5)->default('en');
            $table->json('source')->nullable();
            $table->string('status', 20)->default('pending')->index();
            $table->timestamp('email_verified_at')->nullable();

            // CV autofill (Phase 7).
            $table->boolean('autofill_used')->default(false);
            $table->unsignedSmallInteger('fields_edited_count')->default(0);

            $table->string('cv_path', 100)->nullable();
            $table->string('cv_original_name', 190)->nullable();
            $table->string('cv_mime', 100)->nullable();
            $table->unsignedInteger('cv_size')->nullable();
            $table->timestamp('cv_uploaded_at')->nullable();

            $table->json('pending_update')->nullable();
            $table->timestamps();
        });

        Schema::create('candidate_skill', function (Blueprint $table) {
            $table->foreignId('candidate_id')->constrained()->cascadeOnDelete();
            $table->foreignId('skill_id')->constrained()->cascadeOnDelete();
            $table->primary(['candidate_id', 'skill_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('candidate_skill');
        Schema::dropIfExists('candidates');
    }
};
