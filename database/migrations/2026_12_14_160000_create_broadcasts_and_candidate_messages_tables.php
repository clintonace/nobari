<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| Phase 11 addition: messages to candidates.
|
| broadcasts         an email staff write in the admin (Recruitment → Messages)
|                    and send to a group of candidates (a category, chosen
|                    candidates or one person). Subject and text in English and
|                    German; who it went to is described in "audience".
| candidate_messages the candidate's inbox on the dashboard: a copy of each
|                    email the site sends them (recruitment emails, job alerts,
|                    messages from staff…), so they can read it in the app too.
|                    The email itself is still sent. Sign-in emails (confirm
|                    address, set password) are not copied.
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('broadcasts', function (Blueprint $table) {
            $table->id();
            $table->json('subject');
            $table->json('body');
            $table->json('audience');
            $table->unsignedInteger('recipients_count')->default(0);
            $table->foreignId('sent_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();
        });

        Schema::create('candidate_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('candidate_id')->constrained()->cascadeOnDelete();
            $table->foreignId('email_log_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('broadcast_id')->nullable()->constrained()->nullOnDelete();
            $table->string('kind', 60);
            $table->string('subject');
            $table->text('body');
            $table->string('button_label', 120)->nullable();
            $table->string('button_url', 2048)->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamp('created_at')->nullable();

            $table->index(['candidate_id', 'created_at']);
            $table->index(['candidate_id', 'read_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('candidate_messages');
        Schema::dropIfExists('broadcasts');
    }
};
