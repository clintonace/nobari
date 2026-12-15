<?php

namespace App\Support\Talent;

use App\Settings\SiteSettings;

/**
 * Whether the CV tools can be used (Phase 11 addition): set up on the server
 * (config) and switched on by a super_admin at /admin/settings (SiteSettings).
 */
final class CvTools
{
    /** "Fill with AI": Ollama reads the CV. */
    public static function autofillAvailable(): bool
    {
        return (bool) config('talent.autofill.enabled')
            && filled(config('services.ollama.url'))
            && app(SiteSettings::class)->cv_ai_enabled;
    }

    /** "Scan my CV and copy", and the copy panel beside the education and work forms. */
    public static function scannerAvailable(): bool
    {
        return (bool) config('talent.scanner.enabled')
            && filled(config('services.cv_scanner.url'))
            && app(SiteSettings::class)->cv_scanner_enabled;
    }
}
