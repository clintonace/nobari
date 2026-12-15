<?php

namespace App\Settings;

use App\Models\MediaAsset;
use App\Support\ContactTopic;
use Illuminate\Support\Facades\Storage;
use Spatie\LaravelSettings\Settings;

/**
 * Company contact details and contact-form routing, edited by super_admin at
 * /admin/settings and shown in the public footer.
 *
 * Every change is written to the activity log (App\Listeners\LogSettingsChanges).
 */
class SiteSettings extends Settings
{
    public string $contact_email;

    public ?string $phone;

    public ?string $address;

    /** International format, e.g. +4915112345678. Turned into a wa.me link. */
    public ?string $whatsapp_number;

    /*
     * Footer links, in display order: [['network' => 'linkedin', 'url' => 'https://…'], …]
     * No @var docblock on purpose: spatie/laravel-settings reads it to pick a cast,
     * and the plain native `array` type needs none.
     */
    public array $social_links;

    /*
     * ContactTopic value => email, or null to use contact_email.
     */
    public array $routing_emails;

    /*
     * The CV tools in the Talent Network form (Phase 11 addition): "Fill with
     * AI" (Ollama) and "Scan my CV and copy" (the CV scanner). Off hides the
     * option and stops it being used (App\Livewire\TalentRegistration).
     */
    public bool $cv_ai_enabled;

    public bool $cv_scanner_enabled;

    /*
     * The company logo (Phase 11 addition): a path on the "public" disk, or
     * null to show the name NOBARI as text. logo_dark_path is an optional
     * light version for dark mode. Shown by <x-brand-logo>, the admin
     * (AdminPanelProvider) and the email header.
     */
    public ?string $logo_path;

    public ?string $logo_dark_path;

    /*
     * The photo beside the sign-in forms (Phase 11 addition): a media library
     * id, or null for none. auth_image_talent is on the talent login and
     * password pages, auth_image_admin on /admin/login.
     */
    public ?int $auth_image_talent;

    public ?int $auth_image_admin;

    /** Where uploaded logos are kept on the "public" disk. */
    public const LOGO_DIRECTORY = 'branding';

    public static function group(): string
    {
        return 'site';
    }

    /**
     * The sign-in page photo for 'talent' or 'admin', if one is chosen and still in the media library.
     */
    public function authImage(string $area): ?MediaAsset
    {
        $id = $area === 'admin' ? $this->auth_image_admin : $this->auth_image_talent;

        return $id ? MediaAsset::query()->find($id) : null;
    }

    /**
     * Where a contact form message about $topic should go.
     */
    public function routingEmailFor(ContactTopic $topic): string
    {
        $email = $this->routing_emails[$topic->value] ?? null;

        return filled($email) ? $email : $this->contact_email;
    }

    /**
     * https://wa.me/<digits> or null when no WhatsApp number is set.
     */
    public function whatsappUrl(): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $this->whatsapp_number);

        return $digits !== '' ? "https://wa.me/{$digits}" : null;
    }

    /**
     * tel: link value (digits and a leading +), or null.
     */
    public function phoneHref(): ?string
    {
        if (blank($this->phone)) {
            return null;
        }

        return 'tel:'.preg_replace('/(?!^\+)[^\d]/', '', trim($this->phone));
    }

    /**
     * Public URL of the logo, or null when none is set.
     */
    public function logoUrl(): ?string
    {
        return self::publicUrl($this->logo_path);
    }

    /**
     * Public URL of the dark-mode logo, or null (then the main logo is used in both modes).
     */
    public function logoDarkUrl(): ?string
    {
        return $this->logoUrl() !== null ? self::publicUrl($this->logo_dark_path) : null;
    }

    /**
     * The logo for emails, whose header is dark: the dark-mode logo if there
     * is one, else the main logo. PNG or JPEG only, as many mail apps do not
     * show SVG or WebP. Null means the email header shows the name as text.
     */
    public function emailLogoUrl(): ?string
    {
        if ($this->logoUrl() === null) {
            return null;
        }

        foreach ([$this->logo_dark_path, $this->logo_path] as $path) {
            if (filled($path) && preg_match('/\.(png|jpe?g)$/i', $path) && ($url = self::publicUrl($path)) !== null) {
                return $url;
            }
        }

        return null;
    }

    private static function publicUrl(?string $path): ?string
    {
        if (blank($path) || ! str_starts_with($path, self::LOGO_DIRECTORY.'/')) {
            return null;
        }

        return Storage::disk('public')->url($path);
    }
}
