<?php

use App\Support\ContactTopic;
use Spatie\LaravelSettings\Migrations\SettingsMigration;

/*
| Default site settings. Runs with `php artisan migrate`.
| Replace these placeholders in /admin/settings with NOBARI's approved details.
*/

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('site.contact_email', 'info@nobari.local');
        $this->migrator->add('site.phone', null);
        $this->migrator->add('site.address', null);
        $this->migrator->add('site.whatsapp_number', null);
        $this->migrator->add('site.social_links', []);
        $this->migrator->add(
            'site.routing_emails',
            array_fill_keys(ContactTopic::values(), null),
        );
    }
};
