<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
| Job alerts (Phase 11): when a role's alert emails went out. Roles that are
| already published count as sent, so switching the feature on does not email
| candidates about roles that have been online for weeks.
*/

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('job_roles', function (Blueprint $table) {
            $table->timestamp('alerts_sent_at')->nullable()->after('closed_at');
        });

        DB::table('job_roles')
            ->where('status', 'published')
            ->where(fn ($query) => $query->whereNull('published_at')->orWhere('published_at', '<=', now()))
            ->update(['alerts_sent_at' => now()]);
    }

    public function down(): void
    {
        Schema::table('job_roles', function (Blueprint $table) {
            $table->dropColumn('alerts_sent_at');
        });
    }
};
