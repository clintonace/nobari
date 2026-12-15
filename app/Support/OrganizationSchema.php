<?php

namespace App\Support;

use App\Settings\SiteSettings;

/**
 * schema.org Organization for the homepage (Phase 10): the company, its
 * contact details and social profiles, all from /admin/settings, so the
 * structured data always matches the footer.
 */
final class OrganizationSchema
{
    /** @return array<string, mixed> */
    public static function make(SiteSettings $settings, string $locale, ?string $description = null): array
    {
        $email = filled($settings->contact_email) ? $settings->contact_email : null;
        $phone = filled($settings->phone) ? trim((string) $settings->phone) : null;

        $profiles = collect($settings->social_links)
            ->pluck('url')
            ->filter(fn ($url) => is_string($url) && preg_match('#^https://#i', $url))
            ->values()
            ->all();

        $contactPoint = array_filter([
            '@type' => 'ContactPoint',
            'contactType' => 'customer support',
            'email' => $email,
            'telephone' => $phone,
            'url' => url($locale.'/'.trans('routes.contact', [], $locale)),
            'availableLanguage' => ['English', 'German'],
        ]);

        return array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'Organization',
            '@id' => url('/').'/#organization',
            'name' => __('ui.brand.legal_name', [], $locale),
            'alternateName' => config('app.name'),
            'url' => url($locale),
            'description' => filled($description) ? $description : null,
            'email' => $email,
            'telephone' => $phone,
            'address' => filled($settings->address) ? preg_replace('/\s*\n\s*/', ', ', trim((string) $settings->address)) : null,
            'sameAs' => $profiles,
            'contactPoint' => $contactPoint,
        ], fn ($value) => $value !== null && $value !== []);
    }
}
