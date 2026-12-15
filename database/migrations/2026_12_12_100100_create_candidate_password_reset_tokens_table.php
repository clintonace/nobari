<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| Set-password and reset-password links for candidates (Phase 11). A table of
| their own: the staff table is keyed by email too, and a candidate and a
| staff member may share an address.
*/

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('candidate_password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('candidate_password_reset_tokens');
    }
};
