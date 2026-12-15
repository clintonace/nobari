<?php

namespace Database\Seeders;

use App\Models\EmailTemplate;
use App\Support\Email\EmailTemplateKey;
use App\Support\Locales;
use Illuminate\Database\Seeder;

/**
 * The editable emails with their default English and German text
 * (lang/{locale}/email_templates.php). The German defaults are written by us,
 * so they start approved. Safe to run again: existing templates are kept.
 */
class EmailTemplateSeeder extends Seeder
{
    public function run(): void
    {
        foreach (EmailTemplateKey::cases() as $key) {
            if (EmailTemplate::query()->where('key', $key)->exists()) {
                continue;
            }

            $template = EmailTemplate::withDefaults($key);
            $template->save();

            foreach (Locales::translations() as $locale) {
                $template->approveTranslation($locale);
            }
        }
    }
}
