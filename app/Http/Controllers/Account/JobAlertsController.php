<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\Candidate;
use App\Support\Account\AccountUrls;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Job alerts on the dashboard (Phase 11): opt in or out of emails about new
 * roles that match the candidate's main field or skills (`talent:job-alerts`).
 * Off by default; switching on is recorded with its date (job_alerts_at).
 */
class JobAlertsController extends Controller
{
    public function show(Request $request): View
    {
        return view('account.job-alerts', ['candidate' => $request->user('candidate')]);
    }

    public function update(Request $request): RedirectResponse
    {
        /** @var Candidate $candidate */
        $candidate = $request->user('candidate');
        $on = $request->validate(['job_alerts' => ['required', 'boolean']])['job_alerts'];
        $on = filter_var($on, FILTER_VALIDATE_BOOLEAN);

        if ($on !== $candidate->job_alerts) {
            $candidate->forceFill([
                'job_alerts' => $on,
                'job_alerts_at' => $on ? now() : null,
            ])->save();

            activity('recruitment')
                ->performedOn($candidate)
                ->causedBy($candidate)
                ->event($on ? 'job_alerts_on' : 'job_alerts_off')
                ->log($on ? 'job_alerts_on' : 'job_alerts_off');
        }

        return redirect()
            ->to(AccountUrls::to('account_alerts'))
            ->with('status', __($on ? 'account.alerts.saved_on' : 'account.alerts.saved_off'));
    }
}
