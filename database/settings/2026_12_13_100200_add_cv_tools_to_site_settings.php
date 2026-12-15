<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/*
| The CV tools in the Talent Network form, switched on and off by super_admin
| at /admin/settings: "Fill with AI" (Ollama) and "Scan my CV and copy" (the
| CV scanner). On by default, as before. Runs with `php artisan migrate`.
*/
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('site.cv_ai_enabled', true);
        $this->migrator->add('site.cv_scanner_enabled', true);
    }
};
