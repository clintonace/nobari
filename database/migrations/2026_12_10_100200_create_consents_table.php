<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Consent records: one row each time a candidate ticks a consent box, with the
 * version of the wording they saw, the language, and when it was given and ends.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('consents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('candidate_id')->constrained()->cascadeOnDelete();
            $table->foreignId('job_role_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 20);
            $table->string('wording_version', 30);
            $table->string('locale', 5);
            $table->timestamp('granted_at');
            $table->timestamp('expires_at')->nullable()->index();
            $table->timestamp('withdrawn_at')->nullable();
            $table->timestamps();

            $table->index(['candidate_id', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('consents');
    }
};
