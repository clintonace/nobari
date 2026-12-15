<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * How the latest submission was filled in (Phase 9): ai, scanner or manual
 * (App\Support\Talent\FillMethod). Null for registrations made before.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('candidates', function (Blueprint $table) {
            $table->string('fill_method', 16)->nullable()->after('fields_edited_count');
        });
    }

    public function down(): void
    {
        Schema::table('candidates', function (Blueprint $table) {
            $table->dropColumn('fill_method');
        });
    }
};
