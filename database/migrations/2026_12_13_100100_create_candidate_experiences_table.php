<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| Work experience (Phase 11 addition): added by the candidate after the
| Talent Network form (step 5) or on their dashboard. Months are stored as
| the first day of the month; ended_on is null while is_current is true.
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('candidate_experiences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('candidate_id')->constrained()->cascadeOnDelete();
            $table->string('job_title', 120);
            $table->string('employer', 150);
            $table->string('location', 120)->nullable();
            $table->date('started_on');
            $table->date('ended_on')->nullable();
            $table->boolean('is_current')->default(false);
            $table->text('description')->nullable();
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();

            $table->index(['candidate_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('candidate_experiences');
    }
};
