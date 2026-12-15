<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Job roles (Phase 4). Translatable columns hold JSON: {"en": ..., "de": ...}.
 * The slug is shared by both languages: /en/careers/{slug}, /de/karriere/{slug}.
 * Salary amounts are whole currency units.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('job_roles', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->json('title');
            $table->string('workstream')->index();
            $table->json('summary')->nullable();
            $table->json('responsibilities')->nullable();
            $table->json('required_skills')->nullable();
            $table->json('preferred_skills')->nullable();
            $table->string('city')->nullable();
            $table->char('country', 2)->index();
            $table->string('work_arrangement')->index();
            $table->string('engagement_type')->index();
            $table->unsignedInteger('salary_min')->nullable();
            $table->unsignedInteger('salary_max')->nullable();
            $table->char('salary_currency', 3)->nullable();
            $table->string('salary_period')->nullable();
            $table->date('deadline')->nullable()->index();
            $table->string('status')->default('draft')->index();
            $table->timestamp('published_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->foreignId('share_image_id')->nullable()->constrained('media_assets')->nullOnDelete();
            $table->json('translation_reviews')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('job_roles');
    }
};
