<?php

namespace App\Http\Controllers;

use App\Mail\CandidatePasswordResetMail;
use App\Models\Candidate;
use App\Services\TalentRegistrar;
use App\Support\Locales;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;

/**
 * The link in the "confirm your email" message: /talent/verify/{candidate}?hash=…&expires=…&signature=…
 *
 * It lives outside the /en and /de routes so queued emails can build it. A valid
 * link confirms the email, activates the profile and applies any held changes,
 * then sends the visitor to the confirmation page in their language. An expired,
 * altered or unknown link shows the same page with a "link not valid" message.
 *
 * Phase 11 (register-by-claim): a confirmed candidate without a dashboard
 * password also gets a fresh set-password link on that page (kept in the
 * session only), so the confirmation email is how they claim the account.
 */
class TalentVerificationController extends Controller
{
    public function __invoke(Request $request, string $candidate, TalentRegistrar $registrar): RedirectResponse
    {
        $record = ctype_digit($candidate) ? Candidate::query()->find((int) $candidate) : null;
        $locale = $record?->preferred_locale ?? Locales::source();

        $valid = $record !== null
            && $request->hasValidSignature()
            && hash_equals($record->verificationHash(), (string) $request->query('hash'));

        $status = $valid ? $registrar->confirm($record) : 'invalid';

        $redirect = redirect()
            ->to(url($locale.'/'.trans('routes.join_confirmed', [], $locale)))
            ->with('talent_confirmation', $status);

        if ($status !== 'invalid' && ! $record->refresh()->hasPassword() && ! $record->isAnonymised()) {
            $token = Password::broker('candidates')->createToken($record);
            $redirect->with('account_claim_url', CandidatePasswordResetMail::urlFor($token, $record->email, $locale));
        }

        return $redirect;
    }
}
