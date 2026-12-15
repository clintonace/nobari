<?php

namespace App\Listeners;

use App\Models\User;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Http\Request;

/**
 * Writes admin sign-ins, failed sign-ins and sign-outs to the activity log
 * (log name "auth"). Only the staff guard is logged; candidates (Phase 10)
 * use their own guard.
 *
 * Registered by Laravel's event discovery (typed handle* methods in app/Listeners).
 */
class LogAdminAuthentication
{
    public const LOG = 'auth';

    private const GUARD = 'web';

    public function __construct(private readonly Request $request) {}

    public function handleLogin(Login $event): void
    {
        if ($event->guard !== self::GUARD || ! $event->user instanceof User) {
            return;
        }

        activity(self::LOG)
            ->causedBy($event->user)
            ->performedOn($event->user)
            ->event('login')
            ->withProperties($this->context(['remember' => $event->remember]))
            ->log('login');
    }

    public function handleFailed(Failed $event): void
    {
        if ($event->guard !== self::GUARD) {
            return;
        }

        $logger = activity(self::LOG)
            ->event('login_failed')
            // The attempted email only, never the password.
            ->withProperties($this->context(['email' => $event->credentials['email'] ?? null]));

        if ($event->user instanceof User) {
            $logger->performedOn($event->user);
        }

        $logger->log('login_failed');
    }

    public function handleLogout(Logout $event): void
    {
        if ($event->guard !== self::GUARD || ! $event->user instanceof User) {
            return;
        }

        activity(self::LOG)
            ->causedBy($event->user)
            ->performedOn($event->user)
            ->event('logout')
            ->withProperties($this->context())
            ->log('logout');
    }

    /**
     * @param  array<string, mixed>  $extra
     * @return array<string, mixed>
     */
    private function context(array $extra = []): array
    {
        return [
            'ip' => $this->request->ip(),
            'user_agent' => mb_substr((string) $this->request->userAgent(), 0, 255),
            ...$extra,
        ];
    }
}
