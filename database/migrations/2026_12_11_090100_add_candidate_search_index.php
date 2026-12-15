<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Full-text search over candidates (Phase 8): profile fields and the CV text.
 *
 * MySQL's default word parser skips words shorter than 3 letters ("BI" in
 * "Power BI") and cannot find a word inside a German compound. The ngram
 * parser indexes every pair of characters instead, so both work. Its
 * stopword list would drop every pair containing "a" or "i", so stopwords
 * are switched off while the index is built (the setting is kept with it).
 */
return new class extends Migration
{
    public const COLUMNS = ['name', 'job_title', 'preferred_role', 'city', 'statement', 'cv_text'];

    public function up(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        DB::statement('SET SESSION innodb_ft_enable_stopword = OFF');
        DB::statement('ALTER TABLE candidates ADD FULLTEXT INDEX candidates_search ('.implode(', ', self::COLUMNS).') WITH PARSER ngram');
        DB::statement('SET SESSION innodb_ft_enable_stopword = ON');
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE candidates DROP INDEX candidates_search');
        }
    }
};
