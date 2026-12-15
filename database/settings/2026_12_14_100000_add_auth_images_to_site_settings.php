<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/*
| Phase 11 addition: the photo shown beside the sign-in forms, one for the
| talent pages (/account/login and the password pages) and one for the admin
| (/admin/login). Media library ids; empty shows no photo.
| `php artisan content:people-images` fills them. Runs with `php artisan migrate`.
*/
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('site.auth_image_talent', null);
        $this->migrator->add('site.auth_image_admin', null);
    }
};
