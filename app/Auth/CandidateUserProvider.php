<?php

namespace App\Auth;

use App\Models\Candidate;
use Illuminate\Auth\EloquentUserProvider;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Builder;

/**
 * Who can use the candidate dashboard (Phase 11): candidates who have
 * confirmed their email address and are not anonymised.
 *
 * Used by the "candidate" guard and the "candidates" password broker, so an
 * unconfirmed profile (which anyone could have typed someone's address into)
 * can neither log in nor be sent a set-password link, and a profile that is
 * anonymised while someone is logged in is logged out on the next request.
 * Email addresses are compared the way they are stored (trimmed, lower case).
 */
class CandidateUserProvider extends EloquentUserProvider
{
    protected function newModelQuery($model = null): Builder
    {
        return parent::newModelQuery($model)
            ->whereNotNull('email_verified_at')
            ->whereNull('anonymised_at');
    }

    public function retrieveByCredentials(#[\SensitiveParameter] array $credentials): ?Authenticatable
    {
        if (isset($credentials['email']) && is_string($credentials['email'])) {
            $credentials['email'] = Candidate::normalizeEmail($credentials['email']);
        }

        return parent::retrieveByCredentials($credentials);
    }
}
