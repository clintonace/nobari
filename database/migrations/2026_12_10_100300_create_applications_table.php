<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Applications for a role. One per candidate and role. role_title keeps the
 * title as it was, in case the role is deleted later.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('applications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('candidate_id')->constrained()->cascadeOnDelete();
            $table->foreignId('job_role_id')->nullable()->constrained()->nullOnDelete();
            $table->string('role_title', 190);
            $table->string('status', 30)->default('new')->index();
            $table->timestamp('applied_at');
            $table->timestamps();

            $table->unique(['candidate_id', 'job_role_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('applications');
    }
};
