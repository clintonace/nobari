<?php

namespace App\Actions\Fortify;

use App\Models\Candidate;
use Illuminate\Support\Facades\Validator;
use Laravel\Fortify\Contracts\ResetsUserPasswords;

/**
 * Sets a candidate's password from a set-password or reset link (Phase 11).
 * The first time is how a candidate claims the account (password_set_at).
 * Logs out other browsers by changing the remember token (Fortify's
 * CompletePasswordReset).
 */
class ResetCandidatePassword implements ResetsUserPasswords
{
    use PasswordValidationRules;

    /** @param  array<string, string>  $input */
    public function reset(Candidate $user, array $input): void
    {
        Validator::make($input, [
            'password' => $this->passwordRules(),
        ], [], [
            'password' => __('account.fields.password'),
        ])->validate();

        $claimed = ! $user->hasPassword();

        $user->forceFill([
            'password' => $input['password'],
            'password_set_at' => $user->password_set_at ?? now(),
        ])->save();

        activity('recruitment')
            ->performedOn($user)
            ->causedBy($user)
            ->event($claimed ? 'account_claimed' : 'password_reset')
            ->log($claimed ? 'account_claimed' : 'password_reset');
    }
}
