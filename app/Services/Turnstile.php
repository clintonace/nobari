<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Cloudflare Turnstile: privacy-friendly bot check for public forms.
 * Keys live in config/services.php (TURNSTILE_SITE_KEY / TURNSTILE_SECRET_KEY).
 */
class Turnstile
{
    public const VERIFY_URL = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';

    public const SCRIPT_URL = 'https://challenges.cloudflare.com/turnstile/v0/api.js';

    /** The form field the widget fills in. */
    public const FIELD = 'cf-turnstile-response';

    public function enabled(): bool
    {
        return filled(config('services.turnstile.site_key')) && filled(config('services.turnstile.secret_key'));
    }

    public function siteKey(): ?string
    {
        return config('services.turnstile.site_key');
    }

    /** Fails closed: a network error or a malformed answer counts as "not human". */
    public function verify(?string $token, ?string $ip = null): bool
    {
        if (! $this->enabled()) {
            return true;
        }

        if (blank($token)) {
            return false;
        }

        try {
            $response = Http::asForm()
                ->timeout(5)
                ->post(self::VERIFY_URL, array_filter([
                    'secret' => config('services.turnstile.secret_key'),
                    'response' => $token,
                    'remoteip' => $ip,
                ]));

            return $response->successful() && $response->json('success') === true;
        } catch (Throwable $exception) {
            Log::warning('Turnstile verification failed', ['message' => $exception->getMessage()]);

            return false;
        }
    }
}
