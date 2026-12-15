<?php

namespace App\Rules;

use App\Services\Security\ClamAv;
use App\Services\Security\VirusScanUnavailable;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;

/**
 * The uploaded file must pass a ClamAV scan (Phase 10).
 *
 * An infected file is refused with a plain message (the virus name is only
 * logged). When ClamAV cannot be reached, the file is accepted unless
 * CLAMAV_REQUIRED=true; a stored CV is scanned again by ScanStoredCvJob,
 * which retries until ClamAV is back.
 */
class VirusFree implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $scanner = app(ClamAv::class);

        if (! $value instanceof UploadedFile || ! $value->isValid() || ! $scanner->enabled()) {
            return;
        }

        try {
            $virus = $scanner->scan((string) $value->getRealPath());
        } catch (VirusScanUnavailable $exception) {
            Log::warning('Virus scan unavailable for an upload.', ['error' => $exception->getMessage()]);

            if (config('services.clamav.required')) {
                $fail(__('talent.errors.cv_unchecked'));
            }

            return;
        }

        if ($virus !== null) {
            Log::warning('Infected upload refused.', ['virus' => $virus]);

            $fail(__('talent.errors.cv_virus'));
        }
    }
}
