<?php

namespace App\Http\Responses\Account;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\FailedTwoFactorLoginResponse as FailedTwoFactorLoginResponseContract;

/** A wrong authenticator code or recovery code at login, in the page's language. */
class FailedTwoFactorLoginResponse implements FailedTwoFactorLoginResponseContract
{
    /** @param  Request  $request */
    public function toResponse($request): RedirectResponse
    {
        [$field, $message] = $request->filled('recovery_code')
            ? ['recovery_code', __('account.two_factor.invalid_recovery_code')]
            : ['code', __('account.two_factor.invalid_code')];

        if ($request->wantsJson()) {
            throw ValidationException::withMessages([$field => [$message]]);
        }

        return redirect()->route('two-factor.login')->withErrors([$field => $message]);
    }
}
