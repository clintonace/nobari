<?php

namespace App\Listeners;

use App\Models\Candidate;
use Illuminate\Auth\Events\Login;

/**
 * Remembers when a candidate last logged in to the dashboard (Phase 11),
 * shown to staff on the profile. Staff logins are logged by
 * LogAdminAuthentication instead.
 *
 * Registered by Laravel's event discovery (typed handle* methods in app/Listeners).
 */
class RecordCandidateLogin
{
    public function handleLogin(Login $event): void
    {
        if ($event->guard !== 'candidate' || ! $event->user instanceof Candidate) {
            return;
        }

        // Without the activity log or "updated" events: a login is not a profile change.
        Candidate::query()->whereKey($event->user->getKey())->toBase()->update(['last_login_at' => now()]);
    }
}
