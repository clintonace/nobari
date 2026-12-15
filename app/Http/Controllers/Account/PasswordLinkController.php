<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\Candidate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\View\View;

/**
 * "Set or reset your password" (Phase 11): a confirmed candidate types their
 * email address and gets a link to choose a password (the first time, this
 * is how someone who joined before the dashboard existed claims the account).
 *
 * The page says the same thing whether or not the address has an account,
 * so it never reveals who is in the Talent Network. The email is queued
 * (Candidate::sendPasswordResetNotification); one per address a minute.
 */
class PasswordLinkController extends Controller
{
    public function show(): View
    {
        return view('account.auth.forgot-password');
    }

    public function send(Request $request): RedirectResponse
    {
        $request->validate(
            ['email' => ['required', 'string', 'email:rfc', 'max:190']],
            [],
            ['email' => __('account.fields.email')],
        );

        Password::broker('candidates')->sendResetLink([
            'email' => Candidate::normalizeEmail($request->string('email')->toString()),
        ]);

        return back()->with('status', __('account.forgot.sent'));
    }
}
