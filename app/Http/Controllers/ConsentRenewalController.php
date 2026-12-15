<?php

namespace App\Http\Controllers;

use App\Models\Consent;
use App\Support\Locales;
use App\Support\Talent\ConsentType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * "Keep my profile": the link in the consent reminder email (Phase 8).
 *
 * 1. open(): /talent/consent/{consent}?expires=…&signature=… checks the signed
 *    link, remembers the consent in the session and sends the candidate to the
 *    page in their language. Opening the link changes nothing, so mail
 *    scanners that follow links cannot renew a consent.
 * 2. show(): the page, with the current end date and a "Keep my profile" button.
 * 3. renew(): the button (POST): a new Talent Network consent for another
 *    talent.consent.talent_pool_months months, written to the activity log.
 */
class ConsentRenewalController extends Controller
{
    private const SESSION = 'consent_renewal';

    public function open(Request $request, string $consent): RedirectResponse
    {
        $record = ctype_digit($consent) ? Consent::query()->with('candidate')->find((int) $consent) : null;
        $locale = $record?->candidate?->preferred_locale ?? Locales::source();

        if ($record !== null && $request->hasValidSignature() && self::renewable($record)) {
            $request->session()->put(self::SESSION, $record->getKey());
        } else {
            $request->session()->forget(self::SESSION);
        }

        return redirect()->to(url($locale.'/'.trans('routes.consent_renew', [], $locale)));
    }

    public function show(Request $request): View
    {
        $consent = $this->current($request);
        $renewed = $request->session()->get('consent_renewed');

        return view('pages.consent-renew', [
            'status' => match (true) {
                filled($renewed) => 'renewed',
                $consent !== null => 'ready',
                default => 'invalid',
            },
            'expiresAt' => $renewed ? now()->parse($renewed) : $consent?->expires_at,
        ]);
    }

    public function renew(Request $request): RedirectResponse
    {
        $consent = $this->current($request);
        $locale = app()->getLocale();
        $page = url($locale.'/'.trans('routes.consent_renew', [], $locale));

        if ($consent === null) {
            return redirect()->to($page);
        }

        $type = ConsentType::TalentPool;
        $now = now();

        $new = $consent->candidate->consents()->create([
            'type' => $type,
            'job_role_id' => null,
            'wording_version' => (string) config('talent.consent.version'),
            'locale' => $locale,
            'granted_at' => $now,
            'expires_at' => $now->copy()->addMonthsNoOverflow($type->months()),
        ]);

        activity('recruitment')
            ->performedOn($consent->candidate)
            ->withProperties(['until' => $new->expires_at->toDateString()])
            ->event('consent_renewed')
            ->log('consent_renewed');

        $request->session()->forget(self::SESSION);

        return redirect()->to($page)->with('consent_renewed', $new->expires_at->toIso8601String());
    }

    /** The consent remembered by open(), if it can still be renewed. */
    private function current(Request $request): ?Consent
    {
        $id = $request->session()->get(self::SESSION);
        $consent = $id ? Consent::query()->with('candidate')->find($id) : null;

        return $consent !== null && self::renewable($consent) ? $consent : null;
    }

    /**
     * A Talent Network consent that was not withdrawn, of a profile that is
     * still there, and not already replaced by a renewal.
     */
    private static function renewable(Consent $consent): bool
    {
        return $consent->type === ConsentType::TalentPool
            && $consent->withdrawn_at === null
            && $consent->candidate !== null
            && ! $consent->candidate->isAnonymised()
            && ! $consent->candidate->consents()
                ->where('type', ConsentType::TalentPool)
                ->whereNull('withdrawn_at')
                ->where('granted_at', '>', $consent->granted_at)
                ->exists();
    }
}
