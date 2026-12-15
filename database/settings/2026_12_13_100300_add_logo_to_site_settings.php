<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/*
| The company logo, uploaded by super_admin at /admin/settings (path on the
| "public" disk, under branding/), plus an optional light version for dark
| mode. Empty by default: the name NOBARI is shown as text, as before.
| Runs with `php artisan migrate`.
*/
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('site.logo_path', null);
        $this->migrator->add('site.logo_dark_path', null);
    }
};
