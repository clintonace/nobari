<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| Academic qualifications (Phase 11 addition): added by the candidate after
| the Talent Network form (step 4) or on their dashboard. In the order the
| candidate gave them (position).
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('candidate_educations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('candidate_id')->constrained()->cascadeOnDelete();
            $table->string('qualification', 150);
            $table->string('field_of_study', 150)->nullable();
            $table->string('institution', 150);
            $table->char('country', 2)->nullable();
            $table->unsignedSmallInteger('start_year')->nullable();
            $table->unsignedSmallInteger('end_year')->nullable();
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();

            $table->index(['candidate_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('candidate_educations');
    }
};
