<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\Candidate;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * "My applications" (Phase 11): the candidate's own applications, newest
 * first, with friendly stages (App\Support\Account\ApplicationProgress)
 * instead of the recruiters' internal statuses, and how each one moved
 * (App\Support\Account\ApplicationJourney). Only through the logged-in
 * candidate's relation: there is no id in the URL to change.
 */
class ApplicationsController extends Controller
{
    public function __invoke(Request $request): View
    {
        /** @var Candidate $candidate */
        $candidate = $request->user('candidate');

        return view('account.applications', [
            'applications' => $candidate->applications()->with(['jobRole', 'statusChanges'])->latest('applied_at')->latest('id')->get(),
        ]);
    }
}
