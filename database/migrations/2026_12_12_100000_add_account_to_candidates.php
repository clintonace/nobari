<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| Candidate dashboard (Phase 11).
|
| - password / remember_token: the candidate's own login (the "candidate"
|   guard, separate from the staff "web" guard). Empty until the candidate
|   sets a password from the confirmation email or "Set or reset password".
| - two_factor_*: optional authenticator-app login (Laravel Fortify), stored
|   encrypted by Fortify.
| - german_level: CEFR level, edited on the dashboard.
| - job_alerts: opt-in emails about new roles that match (job_alerts_at: when).
*/

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('candidates', function (Blueprint $table) {
            $table->string('password')->nullable()->after('email_verified_at');
            $table->rememberToken()->after('password');
            $table->timestamp('password_set_at')->nullable()->after('remember_token');
            $table->text('two_factor_secret')->nullable()->after('password_set_at');
            $table->text('two_factor_recovery_codes')->nullable()->after('two_factor_secret');
            $table->timestamp('two_factor_confirmed_at')->nullable()->after('two_factor_recovery_codes');
            $table->timestamp('last_login_at')->nullable()->after('two_factor_confirmed_at');

            $table->string('german_level', 10)->nullable()->after('work_arrangement');

            $table->boolean('job_alerts')->default(false)->after('german_level');
            $table->timestamp('job_alerts_at')->nullable()->after('job_alerts');
        });
    }

    public function down(): void
    {
        Schema::table('candidates', function (Blueprint $table) {
            $table->dropColumn([
                'password', 'remember_token', 'password_set_at', 'two_factor_secret',
                'two_factor_recovery_codes', 'two_factor_confirmed_at', 'last_login_at',
                'german_level', 'job_alerts', 'job_alerts_at',
            ]);
        });
    }
};
