<?php

namespace App\Support;

use Illuminate\Support\Facades\Lang;

/**
 * Where a CMS button can point: any public page, or the contact form with a
 * topic already chosen ("contact:german_lessons" → /en/contact?topic=german_lessons).
 * Storing keys instead of URLs keeps links right in both languages and when
 * slugs change.
 */
final class LinkTarget
{
    private const CONTACT_PREFIX = 'contact:';

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        $options = [];

        foreach (Navigation::allPages() as $page) {
            $options[$page] = Lang::has("ui.nav.{$page}") ? __("ui.nav.{$page}") : __("ui.legal.{$page}");
        }

        foreach (ContactTopic::cases() as $topic) {
            $options[self::CONTACT_PREFIX.$topic->value] = __('admin.link_target.contact_topic', ['topic' => $topic->label()]);
        }

        return $options;
    }

    public static function url(?string $target): ?string
    {
        if (blank($target)) {
            return null;
        }

        if (str_starts_with($target, self::CONTACT_PREFIX)) {
            $topic = ContactTopic::tryFrom(substr($target, strlen(self::CONTACT_PREFIX)));

            return $topic ? route('contact', ['topic' => $topic->value]).'#contact-form' : route('contact');
        }

        return in_array($target, Navigation::allPages(), true) ? route($target) : null;
    }
}
