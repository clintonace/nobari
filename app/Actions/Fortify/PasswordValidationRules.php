<?php

namespace App\Actions\Fortify;

use Illuminate\Validation\Rules\Password;

/** The candidate password rules (Phase 11): at least 10 characters, letters and numbers, confirmed. */
trait PasswordValidationRules
{
    /** @return list<mixed> */
    protected function passwordRules(): array
    {
        return ['required', 'string', Password::min(10)->letters()->numbers()->max(200), 'confirmed'];
    }
}
