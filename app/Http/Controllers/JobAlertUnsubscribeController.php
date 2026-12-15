<?php

namespace App\Http\Controllers;

use App\Models\Candidate;
use App\Support\Locales;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * "Stop job alerts" without logging in (Phase 11): the link in every job
 * alert email.
 *
 * 1. open(): /talent/job-alerts/{candidate}?signature=… checks the signed
 *    link, remembers the candidate in the session and sends them to the page
 *    in their language. Opening the link changes nothing, so mail scanners
 *    that follow links cannot switch alerts off.
 * 2. show(): the page with a "Stop job alerts" button.
 * 3. stop(): the button (POST) switches job alerts off.
 */
class JobAlertUnsubscribeController extends Controller
{
    private const SESSION = 'job_alerts_off';

    public function open(Request $request, string $candidate): RedirectResponse
    {
        $record = ctype_digit($candidate) ? Candidate::query()->find((int) $candidate) : null;
        $locale = $record?->preferred_locale ?? Locales::source();

        if ($record !== null && $request->hasValidSignature() && ! $record->isAnonymised()) {
            $request->session()->put(self::SESSION, $record->getKey());
        } else {
            $request->session()->forget(self::SESSION);
        }

        return redirect()->to(url($locale.'/'.trans('routes.job_alerts_off', [], $locale)));
    }

    public function show(Request $request): View
    {
        $candidate = $this->current($request);

        return view('pages.job-alerts-off', [
            'status' => match (true) {
                (bool) $request->session()->get('job_alerts_stopped') => 'stopped',
                $candidate === null => 'invalid',
                ! $candidate->job_alerts => 'already',
                default => 'ready',
            },
        ]);
    }

    public function stop(Request $request): RedirectResponse
    {
        $candidate = $this->current($request);
        $locale = app()->getLocale();
        $page = url($locale.'/'.trans('routes.job_alerts_off', [], $locale));

        if ($candidate === null) {
            return redirect()->to($page);
        }

        if ($candidate->job_alerts) {
            $candidate->forceFill(['job_alerts' => false, 'job_alerts_at' => null])->save();

            activity('recruitment')
                ->performedOn($candidate)
                ->event('job_alerts_off')
                ->log('job_alerts_off');
        }

        $request->session()->forget(self::SESSION);

        return redirect()->to($page)->with('job_alerts_stopped', true);
    }

    private function current(Request $request): ?Candidate
    {
        $id = $request->session()->get(self::SESSION);
        $candidate = $id ? Candidate::query()->find($id) : null;

        return $candidate !== null && ! $candidate->isAnonymised() ? $candidate : null;
    }
}
