<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('email_logs', function (Blueprint $table) {
            $table->id();
            // Deleting a candidate (right to erasure) deletes their email log too.
            $table->foreignId('candidate_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('template', 60)->index();
            $table->string('mailable', 120);
            $table->string('recipient', 190);
            $table->string('locale', 5);
            $table->string('subject')->nullable();
            $table->string('status', 20)->default('queued')->index();
            $table->string('message_id')->nullable()->index();
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('failed_at')->nullable();
            $table->text('error')->nullable();
            $table->timestamps();

            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('email_logs');
    }
};
