<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| CV version history (Phase 11). The current CV stays on the candidates row
| (cv_path…); each CV it replaced is kept here, on the same private disk,
| until the profile is deleted or anonymised.
*/

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('candidate_cvs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('candidate_id')->constrained()->cascadeOnDelete();
            $table->string('path');
            $table->string('original_name')->nullable();
            $table->string('mime', 100)->nullable();
            $table->unsignedInteger('size')->nullable();
            $table->timestamp('uploaded_at')->nullable();
            $table->timestamp('replaced_at');
            $table->timestamps();

            $table->index(['candidate_id', 'replaced_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('candidate_cvs');
    }
};
